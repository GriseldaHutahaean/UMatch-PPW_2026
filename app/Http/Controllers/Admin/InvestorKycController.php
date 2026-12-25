<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InvestorDocument;
use App\Models\InvestorProfile;
use App\Models\User;
use App\Services\AdminVerificationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InvestorKycController extends Controller
{
    public function __construct(private readonly AdminVerificationService $verificationService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['all', 'pending', 'verified', 'rejected', 'revision_required'])],
            'sort' => ['nullable', 'string', Rule::in(['latest', 'oldest'])],
        ]);

        $search = trim((string) ($validated['q'] ?? ''));
        $status = $validated['status'] ?? 'all';
        $sort = $validated['sort'] ?? 'latest';

        $query = InvestorProfile::query()
            ->with(['user', 'documents']);

        if ($search !== '') {
            $numericId = preg_replace('/[^0-9]/', '', $search);
            $query->where(function (Builder $builder) use ($search, $numericId): void {
                $builder->where('tingkat_risiko', 'like', "%{$search}%")
                    ->orWhere('jenis_investor', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                        ->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));

                if ($numericId !== '') {
                    $builder->orWhere('investor_profile_id', (int) $numericId);
                }
            });
        }

        if ($status !== 'all') {
            $aliases = match ($status) {
                'pending' => ['pending', 'menunggu'],
                'verified' => ['verified', 'terverifikasi'],
                'rejected' => ['rejected', 'ditolak'],
                'revision_required' => ['revision_required', 'perlu_perbaikan'],
            };
            $placeholders = implode(', ', array_fill(0, count($aliases), '?'));
            $query->whereRaw("LOWER(status_verifikasi) IN ({$placeholders})", $aliases);
        }

        if ($sort === 'oldest') {
            $query->orderByRaw('COALESCE(submitted_at, "1970-01-01") ASC')
                ->orderBy('investor_profile_id');
        } else {
            $query->orderByRaw('COALESCE(submitted_at, "1970-01-01") DESC')
                ->orderByDesc('investor_profile_id');
        }

        $submissions = $query->paginate(10)->withQueryString();
        $stats = $this->verificationService->computeStats('investor', InvestorProfile::class);
        $history = $this->verificationService->recentHistory('investor', 10);
        $sidebarCounts = $this->verificationService->sidebarCounts();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'rows' => collect($submissions->items())->map(fn (InvestorProfile $profile): array => $this->formatTableRow($profile))->values()->all(),
                'pagination' => [
                    'current_page' => $submissions->currentPage(),
                    'last_page' => $submissions->lastPage(),
                    'total' => $submissions->total(),
                    'links_html' => $submissions->links()->toHtml(),
                ],
                'history' => $history,
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.investor-kyc', [
            'admin' => $admin,
            'submissions' => $submissions,
            'formattedRows' => collect($submissions->items())->map(fn (InvestorProfile $profile): array => $this->formatTableRow($profile))->all(),
            'stats' => $stats,
            'history' => $history,
            'sidebarCounts' => $sidebarCounts,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(InvestorProfile $investorProfile): JsonResponse
    {
        $investorProfile->load(['user', 'documents', 'reviewer', 'verificationLogs']);

        $submittedAt = $this->resolveSubmittedAt($investorProfile);
        $statusMeta = $this->verificationService->statusMeta($investorProfile->status_verifikasi);

        return response()->json([
            'id' => $investorProfile->getKey(),
            'code' => $this->formatCode($investorProfile->getKey()),
            'nama' => $investorProfile->user?->nama ?? '—',
            'email' => $investorProfile->user?->email ?? '—',
            'no_hp' => $investorProfile->user?->no_hp ?: 'Belum diisi',
            'nik' => $investorProfile->nik,
            'pekerjaan' => $investorProfile->pekerjaan,
            'penghasilan_label' => 'Rp '.number_format((float) $investorProfile->penghasilan, 0, ',', '.'),
            'jenis_investor' => $investorProfile->jenis_investor,
            'tingkat_risiko' => $investorProfile->tingkat_risiko,
            'tujuan_investasi' => $investorProfile->tujuan_investasi,
            'face_verification' => $this->faceVerificationStatus($investorProfile),
            'status_raw' => $investorProfile->status_verifikasi,
            'status' => $statusMeta,
            'catatan_verifikasi' => $investorProfile->catatan_verifikasi,
            'submitted_at_label' => $this->verificationService->formatDateTime($submittedAt),
            'reviewed_at_label' => $this->verificationService->formatDateTime($investorProfile->reviewed_at),
            'reviewed_by_name' => $investorProfile->reviewer?->getAdminDisplayName(),
            'documents' => $investorProfile->documents->map(function (InvestorDocument $document): array {
                $exists = Storage::disk('local')->exists($document->file_dokumen);
                $uploadedAt = $document->tanggal_unggah ? Carbon::parse($document->tanggal_unggah) : null;

                return [
                    'id' => $document->getKey(),
                    'jenis_dokumen' => $document->jenis_dokumen,
                    'tanggal_unggah' => $this->verificationService->formatDateTime($uploadedAt),
                    'exists' => $exists,
                    'is_image' => $this->verificationService->isPreviewableImage($document->file_dokumen),
                    'is_pdf' => $this->verificationService->isPreviewablePdf($document->file_dokumen),
                    'preview_url' => route('admin.investor-kyc.document', $document),
                ];
            })->values()->all(),
            'history' => $investorProfile->verificationLogs->map(
                fn ($log): array => $this->verificationService->formatLogItem($log, $investorProfile->user?->nama ?? "Investor #{$investorProfile->getKey()}")
            )->values()->all(),
        ]);
    }

    public function decide(Request $request, InvestorProfile $investorProfile): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in(['approve', 'reject', 'revision'])],
            'reason' => ['required_if:decision,reject,revision', 'nullable', 'string', 'min:5', 'max:2000'],
            'expected_status' => ['nullable', 'string', 'max:50'],
        ], [
            'reason.required_if' => 'Alasan wajib diisi ketika menolak atau meminta perbaikan dokumen KYC.',
            'reason.min' => 'Alasan minimal 5 karakter agar investor memahami tindak lanjutnya.',
        ]);

        /** @var User $admin */
        $admin = auth()->user();
        $spec = $this->verificationService->decisionSpec($validated['decision']);
        $reason = isset($validated['reason']) ? trim($validated['reason']) : null;

        $result = DB::transaction(function () use ($investorProfile, $validated, $spec, $reason, $admin): array {
            $locked = InvestorProfile::query()
                ->with('user')
                ->whereKey($investorProfile->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $currentMeta = $this->verificationService->statusMeta($locked->status_verifikasi);

            if (isset($validated['expected_status']) && $validated['expected_status'] !== '' && $validated['expected_status'] !== $locked->status_verifikasi) {
                return [
                    'conflict' => true,
                    'message' => "Pengajuan KYC ini baru saja diproses (status saat ini: {$currentMeta['label']}). Muat ulang detail sebelum melanjutkan.",
                ];
            }

            if ($currentMeta['key'] === $spec['status']) {
                return [
                    'conflict' => true,
                    'message' => "Investor ini sudah berstatus {$currentMeta['label']}.",
                ];
            }

            $previousStatus = $locked->status_verifikasi;
            $storedReason = $validated['decision'] === 'approve' ? null : $reason;

            $locked->forceFill([
                'status_verifikasi' => $spec['status'],
                'reviewed_at' => now(),
                'reviewed_by' => $admin->getKey(),
                'catatan_verifikasi' => $storedReason,
                'submitted_at' => $locked->submitted_at ?? $this->resolveSubmittedAt($locked) ?? now(),
            ])->save();

            [$notifTitle, $notifBody] = match ($validated['decision']) {
                'approve' => [
                    'KYC terverifikasi',
                    'Identitasmu sudah diverifikasi Admin.',
                ],
                'reject' => [
                    'KYC ditolak',
                    "Pengajuan KYC ditolak oleh Admin. Alasan: {$reason}",
                ],
                'revision' => [
                    'Perbaikan dokumen KYC diminta',
                    "Admin meminta perbaikan dokumen KYC. Catatan: {$reason}",
                ],
            };

            $this->verificationService->recordDecisionAudit(
                verifiableType: 'investor',
                verifiableId: (int) $locked->getKey(),
                targetUserId: (int) $locked->user_id,
                admin: $admin,
                action: $spec['action'],
                previousStatus: $previousStatus,
                newStatus: $spec['status'],
                reason: $storedReason,
                notificationType: 'kyc',
                notificationTitle: $notifTitle,
                notificationBody: $notifBody,
            );

            return [
                'conflict' => false,
                'profile' => $locked,
            ];
        });

        if ($result['conflict']) {
            return response()->json(['message' => $result['message']], 409);
        }

        $investorName = $investorProfile->user?->nama ?? "Investor #{$investorProfile->getKey()}";

        return response()->json([
            'message' => "Keputusan KYC untuk {$investorName} berhasil disimpan.",
            'status' => $this->verificationService->statusMeta($result['profile']->status_verifikasi),
        ]);
    }

    public function document(InvestorDocument $document): StreamedResponse
    {
        $ext = pathinfo($document->file_dokumen, PATHINFO_EXTENSION) ?: 'bin';
        $filename = "investor-{$document->investor_profile_id}-{$document->jenis_dokumen}.{$ext}";

        return $this->verificationService->streamLocalDocument($document->file_dokumen, $filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTableRow(InvestorProfile $profile): array
    {
        $submittedAt = $this->resolveSubmittedAt($profile);

        return [
            'id' => $profile->getKey(),
            'code' => $this->formatCode($profile->getKey()),
            'nama' => $profile->user?->nama ?? '—',
            'email' => $profile->user?->email ?? '—',
            'tingkat_risiko' => $profile->tingkat_risiko ?: 'Belum diisi',
            'face_verification' => $this->faceVerificationStatus($profile),
            'submitted_at_label' => $this->verificationService->formatDate($submittedAt),
            'status' => $this->verificationService->statusMeta($profile->status_verifikasi),
            'detail_url' => route('admin.investor-kyc.show', $profile),
            'decide_url' => route('admin.investor-kyc.decide', $profile),
        ];
    }

    /**
     * UMatch uses manual admin inspection of Selfie + KTP without an automated face-matching engine.
     *
     * @return array{label: string, toneClass: string}
     */
    private function faceVerificationStatus(InvestorProfile $profile): array
    {
        $hasSelfie = $profile->documents->contains(
            fn (InvestorDocument $doc): bool => strtolower($doc->jenis_dokumen) === 'selfie'
        );

        if (! $hasSelfie) {
            return [
                'label' => 'Belum tersedia',
                'toneClass' => 'text-slate-400',
            ];
        }

        return match ($this->verificationService->statusMeta($profile->status_verifikasi)['key']) {
            'verified' => [
                'label' => 'Diverifikasi manual',
                'toneClass' => 'text-emerald-600',
            ],
            'rejected' => [
                'label' => 'Ditolak manual',
                'toneClass' => 'text-rose-600',
            ],
            'revision_required' => [
                'label' => 'Perlu perbaikan',
                'toneClass' => 'text-orange-600',
            ],
            default => [
                'label' => 'Belum diproses',
                'toneClass' => 'text-amber-600',
            ],
        };
    }

    private function resolveSubmittedAt(InvestorProfile $profile): ?Carbon
    {
        if ($profile->submitted_at !== null) {
            return $profile->submitted_at;
        }

        $earliestDoc = $profile->documents->min('tanggal_unggah');
        if ($earliestDoc !== null) {
            return Carbon::parse($earliestDoc);
        }

        return $profile->user?->created_at;
    }

    private function formatCode(int|string $id): string
    {
        return 'KYC-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
