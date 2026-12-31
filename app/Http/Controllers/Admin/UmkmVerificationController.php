<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UmkmDocument;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\VerificationLog;
use App\Services\Admin\AdminConsoleService;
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
    public function __construct(private readonly AdminConsoleService $consoleService) {}

    public function index(Request $request): View|JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['all', 'pending', 'under_review', 'approved', 'rejected', 'revision_required'])],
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
                'under_review' => ['under_review', 'sedang_ditinjau'],
                'approved' => ['approved', 'disetujui', 'verified', 'terverifikasi'],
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
        $stats = $this->computeStats();
        $history = $this->recentHistory();
        $sidebarCounts = $this->consoleService->sidebarCounts();
        $formattedRows = collect($submissions->items())->map(fn (UmkmProfile $p): array => $this->formatTableRow($p))->values()->all();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'stats' => $stats,
                'sidebar_counts' => $sidebarCounts,
                'rows' => $formattedRows,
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
            'sidebarCounts' => $sidebarCounts,
            'stats' => $stats,
            'formattedRows' => $formattedRows,
            'submissions' => $submissions,
            'history' => $history,
            'filters' => [
                'q' => $search,
                'status' => $status,
                'sort' => $sort,
            ],
        ]);
    }

    public function show(UmkmProfile $umkmProfile): JsonResponse
    {
        $umkmProfile->load(['user', 'documents', 'reviewer']);

        $settings = $umkmProfile->store_settings ?? [];
        $logs = VerificationLog::query()
            ->where('verifiable_type', 'umkm')
            ->where('verifiable_id', $umkmProfile->getKey())
            ->orderByDesc('decided_at')
            ->orderByDesc('id')
            ->get()
            ->map(fn (VerificationLog $log): array => [
                'id' => $log->getKey(),
                'action' => $log->action,
                'new_status_label' => $this->mapStatus($log->new_status)['label'],
                'admin_name' => $log->admin_name,
                'reason' => $log->reason,
                'decided_at_label' => $this->consoleService->formatDateTime($log->decided_at),
            ])->values()->all();

        $documents = $umkmProfile->documents->map(function (UmkmDocument $doc): array {
            $ext = strtolower(pathinfo((string) $doc->file_dokumen, PATHINFO_EXTENSION));
            $exists = $this->resolveDocumentDisk($doc) !== null;

            return [
                'id' => $doc->getKey(),
                'jenis_dokumen' => $doc->jenis_dokumen,
                'tanggal_unggah_label' => $doc->tanggal_unggah ? Carbon::parse($doc->tanggal_unggah)->timezone('Asia/Jakarta')->format('d M Y, H:i') : '—',
                'extension' => $ext,
                'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true),
                'is_pdf' => $ext === 'pdf',
                'exists' => $exists,
                'preview_url' => route('admin.umkm-verification.document', ['document' => $doc->getKey()]),
                'download_url' => route('admin.umkm-verification.document', ['document' => $doc->getKey(), 'download' => 1]),
            ];
        })->values()->all();

        return response()->json([
            'id' => $umkmProfile->getKey(),
            'code' => 'KYB-'.str_pad((string) $umkmProfile->getKey(), 5, '0', STR_PAD_LEFT),
            'umkm' => [
                'nama_usaha' => $umkmProfile->nama_usaha,
                'kategori_usaha' => $umkmProfile->kategori_usaha,
                'deskripsi' => $umkmProfile->deskripsi ?: 'Belum ada deskripsi usaha.',
                'alamat_usaha' => $umkmProfile->alamat_usaha ?: 'Belum diisi',
                'kontak_usaha' => $umkmProfile->kontak_usaha ?: ($umkmProfile->user?->no_hp ?: 'Belum diisi'),
                'email' => $settings['info']['email'] ?? $umkmProfile->user?->email ?? '—',
                'tahun_berdiri' => $settings['info']['tahun_berdiri'] ?? '—',
                'terima_investasi' => (bool) $umkmProfile->terima_investasi,
                'target_pendanaan_formatted' => $umkmProfile->target_pendanaan
                    ? 'Rp '.number_format((float) $umkmProfile->target_pendanaan, 0, ',', '.')
                    : '—',
                'submitted_at_label' => $this->consoleService->formatDateTime($umkmProfile->submitted_at),
                'status' => $this->mapStatus($umkmProfile->status_verifikasi),
                'catatan_verifikasi' => $umkmProfile->catatan_verifikasi,
            ],
            'owner' => [
                'nama' => $umkmProfile->user?->nama ?? '—',
                'email' => $umkmProfile->user?->email ?? '—',
                'no_hp' => $umkmProfile->user?->no_hp ?: 'Belum diisi',
                'status_akun' => ucfirst((string) ($umkmProfile->user?->status_akun ?? 'aktif')),
            ],
            'documents' => $documents,
            'logs' => $logs,
        ]);
    }

    public function document(Request $request, UmkmDocument $document): StreamedResponse
    {
        $disk = $this->resolveDocumentDisk($document);
        abort_if($disk === null, 404, 'Dokumen tidak ditemukan pada penyimpanan.');

        $path = (string) $document->file_dokumen;
        $filename = basename($path);

        if ($request->boolean('download')) {
            return Storage::disk($disk)->download($path, $filename);
        }

        return Storage::disk($disk)->response($path);
    }

    public function decide(Request $request, UmkmProfile $umkmProfile): JsonResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'string', Rule::in(['under_review', 'approve', 'reject', 'revision_required'])],
            'reason' => [
                Rule::requiredIf(in_array($request->input('action'), ['reject', 'revision_required'], true)),
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'reason.required' => 'Alasan atau catatan wajib diisi untuk penolakan maupun permintaan perbaikan.',
        ]);

        /** @var User $admin */
        $admin = auth()->user();
        $action = $validated['action'];
        $reason = filled($validated['reason'] ?? null) ? trim((string) $validated['reason']) : null;

        $newStatus = match ($action) {
            'approve' => 'verified',
            'reject' => 'rejected',
            'revision_required' => 'revision_required',
            default => 'under_review',
        };

        DB::transaction(function () use ($umkmProfile, $admin, $action, $newStatus, $reason): void {
            /** @var UmkmProfile $locked */
            $locked = UmkmProfile::query()->whereKey($umkmProfile->getKey())->lockForUpdate()->firstOrFail();
            $previousStatus = (string) $locked->status_verifikasi;

            $locked->forceFill([
                'status_verifikasi' => $newStatus,
                'reviewed_at' => $action === 'under_review' ? $locked->reviewed_at : now(),
                'reviewed_by' => $admin->getKey(),
                'catatan_verifikasi' => $reason,
            ])->save();

            [$notifTitle, $notifBody] = match ($action) {
                'approve' => [
                    'Verifikasi UMKM disetujui',
                    "Selamat! Usaha {$locked->nama_usaha} telah disetujui dan berstatus terverifikasi di UMatch.",
                ],
                'reject' => [
                    'Verifikasi UMKM ditolak',
                    "Pengajuan verifikasi {$locked->nama_usaha} ditolak. Alasan: {$reason}",
                ],
                'revision_required' => [
                    'Perbaikan data verifikasi UMKM diperlukan',
                    "Admin meminta perbaikan untuk {$locked->nama_usaha}. Catatan: {$reason}",
                ],
                default => [
                    'Pengajuan UMKM sedang ditinjau',
                    "Pengajuan verifikasi {$locked->nama_usaha} sedang diperiksa oleh tim Admin UMatch.",
                ],
            };

            $this->consoleService->recordDecisionAudit(
                verifiableType: 'umkm',
                verifiableId: $locked->getKey(),
                targetUserId: (int) $locked->user_id,
                admin: $admin,
                action: $action,
                previousStatus: $previousStatus,
                newStatus: $newStatus,
                reason: $reason,
                notificationType: 'verifikasi_umkm',
                notificationTitle: $notifTitle,
                notificationBody: $notifBody,
            );
        });

        $message = match ($action) {
            'approve' => 'Pengajuan UMKM berhasil disetujui.',
            'reject' => 'Pengajuan UMKM ditolak dan alasan telah dikirim ke pemilik.',
            'revision_required' => 'Permintaan perbaikan telah dikirim ke pemilik UMKM.',
            default => 'Status pengajuan diubah menjadi Under Review.',
        };

        return response()->json([
            'message' => $message,
            'status' => $this->mapStatus($newStatus),
        ]);
    }

    private function resolveDocumentDisk(UmkmDocument $document): ?string
    {
        $path = (string) $document->file_dokumen;
        if ($path === '') {
            return null;
        }

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return $disk;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function computeStats(): array
    {
        $pendingCount = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $approvedThisMonth = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?, ?, ?)', ['verified', 'terverifikasi', 'approved', 'disetujui'])
            ->where('reviewed_at', '>=', now('Asia/Jakarta')->startOfMonth())
            ->count();

        $reviewedProfiles = UmkmProfile::query()
            ->whereNotNull('submitted_at')
            ->whereNotNull('reviewed_at')
            ->get(['submitted_at', 'reviewed_at']);

        if ($reviewedProfiles->isEmpty()) {
            $avgFormatted = '0 hari';
        } else {
            $totalHours = $reviewedProfiles->sum(function (UmkmProfile $p): float {
                return max(0.0, (float) Carbon::parse($p->submitted_at)->diffInMinutes(Carbon::parse($p->reviewed_at)) / 60.0);
            });
            $avgDays = ($totalHours / $reviewedProfiles->count()) / 24.0;
            $avgFormatted = number_format($avgDays, 1, ',', '.').' hari';
        }

        return [
            'pending_count' => $pendingCount,
            'pending_count_formatted' => number_format($pendingCount, 0, ',', '.'),
            'approved_this_month' => $approvedThisMonth,
            'approved_this_month_formatted' => number_format($approvedThisMonth, 0, ',', '.'),
            'avg_process_days_formatted' => $avgFormatted,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function recentHistory(): array
    {
        return VerificationLog::query()
            ->where('verifiable_type', 'umkm')
            ->with('umkmProfile')
            ->orderByDesc('decided_at')
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function (VerificationLog $log): array {
                $statusMeta = $this->mapStatus($log->new_status);

                return [
                    'id' => $log->getKey(),
                    'nama_usaha' => $log->umkmProfile?->nama_usaha ?? 'UMKM #'.$log->verifiable_id,
                    'action' => $log->action,
                    'decision_label' => match ($log->action) {
                        'approve' => 'Disetujui',
                        'reject' => 'Ditolak',
                        'revision_required' => 'Minta Perbaikan',
                        default => 'Under Review',
                    },
                    'status_badge' => $statusMeta['badgeClass'],
                    'admin_name' => $log->admin_name,
                    'reason' => $log->reason,
                    'decided_at_label' => $this->consoleService->formatDateTime($log->decided_at),
                ];
            })->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatTableRow(UmkmProfile $profile): array
    {
        return [
            'id' => $profile->getKey(),
            'code' => 'KYB-'.str_pad((string) $profile->getKey(), 5, '0', STR_PAD_LEFT),
            'nama_usaha' => $profile->nama_usaha,
            'owner_name' => $profile->user?->nama ?? 'Pemilik UMKM',
            'kategori_usaha' => $profile->kategori_usaha ?: 'Umum',
            'documents_count' => (int) ($profile->documents_count ?? $profile->documents->count()),
            'submitted_at_label' => $this->consoleService->formatDate($profile->submitted_at),
            'status' => $this->mapStatus($profile->status_verifikasi),
        ];
    }

    /**
     * @return array{label: string, badgeClass: string}
     */
    private function mapStatus(?string $status): array
    {
        return match (strtolower((string) $status)) {
            'verified', 'terverifikasi', 'approved', 'disetujui' => [
                'label' => 'Approved',
                'badgeClass' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
            ],
            'rejected', 'ditolak' => [
                'label' => 'Rejected',
                'badgeClass' => 'bg-rose-50 text-rose-700 border-rose-200',
            ],
            'revision_required', 'perlu_perbaikan' => [
                'label' => 'Revision Required',
                'badgeClass' => 'bg-orange-50 text-orange-700 border-orange-200',
            ],
            'under_review', 'sedang_ditinjau' => [
                'label' => 'Under Review',
                'badgeClass' => 'bg-blue-50 text-blue-700 border-blue-200',
            ],
            default => [
                'label' => 'Pending',
                'badgeClass' => 'bg-amber-50 text-amber-700 border-amber-200',
            ],
        };
    }
}
