<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UmkmDocument;
use App\Models\UmkmProfile;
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

class UmkmVerificationController extends Controller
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

        $query = UmkmProfile::query()
            ->with(['user', 'documents'])
            ->withCount('documents');

        if ($search !== '') {
            $numericId = preg_replace('/[^0-9]/', '', $search);
            $query->where(function (Builder $builder) use ($search, $numericId): void {
                $builder->where('nama_usaha', 'like', "%{$search}%")
                    ->orWhere('kategori_usaha', 'like', "%{$search}%")
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                        ->where('nama', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%"));

                if ($numericId !== '') {
                    $builder->orWhere('umkm_profile_id', (int) $numericId);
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
                ->orderBy('umkm_profile_id');
        } else {
            $query->orderByRaw('COALESCE(submitted_at, "1970-01-01") DESC')
                ->orderByDesc('umkm_profile_id');
        }

        $submissions = $query->paginate(10)->withQueryString();
        $stats = $this->verificationService->computeStats('umkm', UmkmProfile::class);
        $history = $this->verificationService->recentHistory('umkm', 10);
        $sidebarCounts = $this->verificationService->sidebarCounts();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'rows' => collect($submissions->items())->map(fn (UmkmProfile $profile): array => $this->formatTableRow($profile))->values()->all(),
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

        return view('admin.umkm-verification', [
            'admin' => $admin,
            'submissions' => $submissions,
            'formattedRows' => collect($submissions->items())->map(fn (UmkmProfile $profile): array => $this->formatTableRow($profile))->all(),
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

    public function show(UmkmProfile $umkmProfile): JsonResponse
    {
        $umkmProfile->load(['user', 'documents', 'reviewer', 'verificationLogs']);

        $submittedAt = $this->resolveSubmittedAt($umkmProfile);
        $statusMeta = $this->verificationService->statusMeta($umkmProfile->status_verifikasi);

        return response()->json([
            'id' => $umkmProfile->getKey(),
            'code' => $this->formatCode($umkmProfile->getKey()),
            'nama_usaha' => $umkmProfile->nama_usaha,
            'kategori_usaha' => $umkmProfile->kategori_usaha,
            'deskripsi' => $umkmProfile->deskripsi ?: 'Belum ada deskripsi usaha.',
            'alamat_usaha' => $umkmProfile->alamat_usaha ?: 'Belum diisi',
            'kontak_usaha' => $umkmProfile->kontak_usaha ?: 'Belum diisi',
            'terima_investasi' => $umkmProfile->terima_investasi,
            'status_raw' => $umkmProfile->status_verifikasi,
            'status' => $statusMeta,
            'catatan_verifikasi' => $umkmProfile->catatan_verifikasi,
            'submitted_at_label' => $this->verificationService->formatDateTime($submittedAt),
            'reviewed_at_label' => $this->verificationService->formatDateTime($umkmProfile->reviewed_at),
            'reviewed_by_name' => $umkmProfile->reviewer?->getAdminDisplayName(),
            'owner' => [
                'nama' => $umkmProfile->user?->nama ?? '—',
                'email' => $umkmProfile->user?->email ?? '—',
                'no_hp' => $umkmProfile->user?->no_hp ?: 'Belum diisi',
            ],
            'documents' => $umkmProfile->documents->map(function (UmkmDocument $document): array {
                $exists = Storage::disk('local')->exists($document->file_dokumen);
                $uploadedAt = $document->tanggal_unggah ? Carbon::parse($document->tanggal_unggah) : null;

                return [
                    'id' => $document->getKey(),
                    'jenis_dokumen' => $document->jenis_dokumen,
                    'tanggal_unggah' => $this->verificationService->formatDateTime($uploadedAt),
                    'exists' => $exists,
                    'is_image' => $this->verificationService->isPreviewableImage($document->file_dokumen),
                    'is_pdf' => $this->verificationService->isPreviewablePdf($document->file_dokumen),
                    'preview_url' => route('admin.umkm-verification.document', $document),
                ];
            })->values()->all(),
            'history' => $umkmProfile->verificationLogs->map(
                fn ($log): array => $this->verificationService->formatLogItem($log, $umkmProfile->nama_usaha)
            )->values()->all(),
        ]);
    }

    public function decide(Request $request, UmkmProfile $umkmProfile): JsonResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', Rule::in(['approve', 'reject', 'revision'])],
            'reason' => ['required_if:decision,reject,revision', 'nullable', 'string', 'min:5', 'max:2000'],
            'expected_status' => ['nullable', 'string', 'max:50'],
        ], [
            'reason.required_if' => 'Alasan wajib diisi ketika menolak atau meminta perbaikan dokumen.',
            'reason.min' => 'Alasan minimal 5 karakter agar pemilik UMKM memahami tindak lanjutnya.',
        ]);

        /** @var User $admin */
        $admin = auth()->user();
        $spec = $this->verificationService->decisionSpec($validated['decision']);
        $reason = isset($validated['reason']) ? trim($validated['reason']) : null;

        $result = DB::transaction(function () use ($umkmProfile, $validated, $spec, $reason, $admin): array {
            $locked = UmkmProfile::query()
                ->whereKey($umkmProfile->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $currentMeta = $this->verificationService->statusMeta($locked->status_verifikasi);

            if (isset($validated['expected_status']) && $validated['expected_status'] !== '' && $validated['expected_status'] !== $locked->status_verifikasi) {
                return [
                    'conflict' => true,
                    'message' => "Pengajuan ini baru saja diproses (status saat ini: {$currentMeta['label']}). Muat ulang detail sebelum melanjutkan.",
                ];
            }

            if ($currentMeta['key'] === $spec['status']) {
                return [
                    'conflict' => true,
                    'message' => "UMKM ini sudah berstatus {$currentMeta['label']}.",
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
                    'Verifikasi UMKM disetujui',
                    "Usaha {$locked->nama_usaha} telah diverifikasi oleh Admin dan kini tampil untuk pelanggan dan investor.",
                ],
                'reject' => [
                    'Verifikasi UMKM ditolak',
                    "Pengajuan verifikasi {$locked->nama_usaha} ditolak. Alasan: {$reason}",
                ],
                'revision' => [
                    'Perbaikan dokumen UMKM diminta',
                    "Admin meminta perbaikan dokumen untuk {$locked->nama_usaha}. Catatan: {$reason}",
                ],
            };

            $this->verificationService->recordDecisionAudit(
                verifiableType: 'umkm',
                verifiableId: (int) $locked->getKey(),
                targetUserId: (int) $locked->user_id,
                admin: $admin,
                action: $spec['action'],
                previousStatus: $previousStatus,
                newStatus: $spec['status'],
                reason: $storedReason,
                notificationType: 'kyb',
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

        return response()->json([
            'message' => "Keputusan verifikasi untuk {$umkmProfile->nama_usaha} berhasil disimpan.",
            'status' => $this->verificationService->statusMeta($result['profile']->status_verifikasi),
        ]);
    }

    public function document(UmkmDocument $document): StreamedResponse
    {
        $ext = pathinfo($document->file_dokumen, PATHINFO_EXTENSION) ?: 'bin';
        $filename = "umkm-{$document->umkm_profile_id}-{$document->jenis_dokumen}.{$ext}";

        return $this->verificationService->streamLocalDocument($document->file_dokumen, $filename);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTableRow(UmkmProfile $profile): array
    {
        $submittedAt = $this->resolveSubmittedAt($profile);

        return [
            'id' => $profile->getKey(),
            'code' => $this->formatCode($profile->getKey()),
            'nama_usaha' => $profile->nama_usaha,
            'owner_name' => $profile->user?->nama ?? '—',
            'kategori_usaha' => $profile->kategori_usaha,
            'documents_count' => (int) ($profile->documents_count ?? $profile->documents->count()),
            'submitted_at_label' => $this->verificationService->formatDate($submittedAt),
            'status' => $this->verificationService->statusMeta($profile->status_verifikasi),
            'detail_url' => route('admin.umkm-verification.show', $profile),
            'decide_url' => route('admin.umkm-verification.decide', $profile),
        ];
    }

    private function resolveSubmittedAt(UmkmProfile $profile): ?Carbon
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
        return 'KYB-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
