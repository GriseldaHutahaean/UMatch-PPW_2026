<?php

namespace App\Services;

use App\Models\InvestorProfile;
use App\Models\Product;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminVerificationService
{
    /**
     * Map raw status_verifikasi values to consistent Indonesian/UI metadata.
     *
     * @return array{key: string, label: string, badgeClass: string}
     */
    public function statusMeta(?string $status): array
    {
        $normalized = strtolower(trim((string) $status));

        return match ($normalized) {
            'verified', 'terverifikasi' => [
                'key' => 'verified',
                'label' => 'Verified',
                'badgeClass' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
            ],
            'rejected', 'ditolak' => [
                'key' => 'rejected',
                'label' => 'Rejected',
                'badgeClass' => 'border-rose-200 bg-rose-50 text-rose-700',
            ],
            'revision_required', 'perlu_perbaikan' => [
                'key' => 'revision_required',
                'label' => 'Perlu Perbaikan',
                'badgeClass' => 'border-orange-200 bg-orange-50 text-orange-700',
            ],
            default => [
                'key' => 'pending',
                'label' => 'Pending',
                'badgeClass' => 'border-amber-200 bg-amber-50 text-amber-700',
            ],
        };
    }

    /**
     * Map decision action key to target status, audit action, and history label.
     *
     * @return array{status: string, action: string, historyLabel: string, tone: string}
     */
    public function decisionSpec(string $decision): array
    {
        return match ($decision) {
            'approve' => [
                'status' => 'verified',
                'action' => 'approved',
                'historyLabel' => 'Disetujui',
                'tone' => 'approved',
            ],
            'reject' => [
                'status' => 'rejected',
                'action' => 'rejected',
                'historyLabel' => 'Ditolak',
                'tone' => 'rejected',
            ],
            'revision' => [
                'status' => 'revision_required',
                'action' => 'revision_requested',
                'historyLabel' => 'Perlu Perbaikan',
                'tone' => 'revision',
            ],
        };
    }

    /**
     * Compute real-time statistics for UMKM KYB or Investor KYC pages.
     *
     * @param  class-string<UmkmProfile|InvestorProfile>  $modelClass
     * @return array{pending_count: int, approved_this_month: int, avg_process_label: string}
     */
    public function computeStats(string $verifiableType, string $modelClass): array
    {
        $pendingCount = $modelClass::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $startOfMonth = now()->startOfMonth();
        $approvedThisMonth = VerificationLog::query()
            ->where('verifiable_type', $verifiableType)
            ->where('action', 'approved')
            ->where('decided_at', '>=', $startOfMonth)
            ->distinct('verifiable_id')
            ->count('verifiable_id');

        if ($approvedThisMonth === 0) {
            $approvedThisMonth = $modelClass::query()
                ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['verified', 'terverifikasi'])
                ->whereNotNull('reviewed_at')
                ->where('reviewed_at', '>=', $startOfMonth)
                ->count();
        }

        $reviewedProfiles = $modelClass::query()
            ->whereNotNull('submitted_at')
            ->whereNotNull('reviewed_at')
            ->get(['submitted_at', 'reviewed_at']);

        $avgProcessLabel = 'Belum ada data';

        if ($reviewedProfiles->isNotEmpty()) {
            $totalMinutes = $reviewedProfiles->sum(function (Model $profile): float {
                /** @var Carbon $submitted */
                $submitted = $profile->getAttribute('submitted_at');
                /** @var Carbon $reviewed */
                $reviewed = $profile->getAttribute('reviewed_at');

                return max(0, $submitted->diffInMinutes($reviewed, false));
            });

            $avgHours = ($totalMinutes / $reviewedProfiles->count()) / 60;
            $avgProcessLabel = $this->formatDuration($avgHours);
        }

        return [
            'pending_count' => $pendingCount,
            'approved_this_month' => $approvedThisMonth,
            'avg_process_label' => $avgProcessLabel,
        ];
    }

    /**
     * Real-time badge counts shared across all Admin Console sidebars.
     *
     * @return array{pending_umkm_kyb: int, pending_investor_kyc: int, pending_content_moderation: int}
     */
    public function sidebarCounts(): array
    {
        $pendingUmkm = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingInvestor = InvestorProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingProducts = Product::query()
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingSocialPosts = DB::table('social_posts')
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        return [
            'pending_umkm_kyb' => $pendingUmkm,
            'pending_investor_kyc' => $pendingInvestor,
            'pending_content_moderation' => $pendingProducts + $pendingSocialPosts,
        ];
    }

    /**
     * Format verification log entries for timeline/history lists.
     *
     * @return list<array<string, mixed>>
     */
    public function recentHistory(string $verifiableType, int $limit = 10): array
    {
        $logs = VerificationLog::query()
            ->where('verifiable_type', $verifiableType)
            ->latest('decided_at')
            ->latest('id')
            ->limit($limit)
            ->get();

        if ($logs->isEmpty()) {
            return [];
        }

        $ids = $logs->pluck('verifiable_id')->unique()->all();

        $targetNames = $verifiableType === 'umkm'
            ? UmkmProfile::query()->whereIn('umkm_profile_id', $ids)->pluck('nama_usaha', 'umkm_profile_id')->all()
            : InvestorProfile::query()
                ->with('user')
                ->whereIn('investor_profile_id', $ids)
                ->get()
                ->mapWithKeys(fn (InvestorProfile $profile): array => [
                    $profile->getKey() => $profile->user?->nama ?? "Investor #{$profile->getKey()}",
                ])
                ->all();

        return $logs->map(fn (VerificationLog $log): array => $this->formatLogItem(
            $log,
            $targetNames[$log->verifiable_id] ?? ucfirst($verifiableType)." #{$log->verifiable_id}"
        ))->all();
    }

    /**
     * Format a single VerificationLog entry for UI & JSON payloads.
     *
     * @return array<string, mixed>
     */
    public function formatLogItem(VerificationLog $log, ?string $targetName = null): array
    {
        $decisionLabel = match ($log->action) {
            'approved' => 'Disetujui',
            'rejected' => 'Ditolak',
            'revision_requested' => 'Perlu Perbaikan',
            default => ucfirst($log->action),
        };

        return [
            'id' => $log->getKey(),
            'target_name' => $targetName,
            'action' => $log->action,
            'decision_label' => $decisionLabel,
            'previous_status' => $log->previous_status,
            'new_status' => $log->new_status,
            'admin_id' => $log->admin_id,
            'admin_name' => $log->admin_name,
            'reason' => $log->reason,
            'decided_at_iso' => $log->decided_at?->toIso8601String(),
            'decided_at_label' => $log->decided_at?->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i') ?? '—',
        ];
    }

    /**
     * Record audit log and send user notification inside an active transaction.
     */
    public function recordDecisionAudit(
        string $verifiableType,
        int $verifiableId,
        int $targetUserId,
        User $admin,
        string $action,
        string $previousStatus,
        string $newStatus,
        ?string $reason,
        string $notificationType,
        string $notificationTitle,
        string $notificationBody,
    ): VerificationLog {
        $log = VerificationLog::query()->create([
            'verifiable_type' => $verifiableType,
            'verifiable_id' => $verifiableId,
            'admin_id' => $admin->getKey(),
            'admin_name' => $admin->getAdminDisplayName(),
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'reason' => $reason,
            'decided_at' => now(),
        ]);

        UserNotification::query()->create([
            'user_id' => $targetUserId,
            'jenis' => $notificationType,
            'judul' => $notificationTitle,
            'isi' => $notificationBody,
            'status_baca' => false,
            'waktu' => now(),
        ]);

        return $log;
    }

    public function formatDate(?Carbon $date, string $fallback = '—'): string
    {
        if ($date === null) {
            return $fallback;
        }

        return $date->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y');
    }

    public function formatDateTime(?Carbon $date, string $fallback = '—'): string
    {
        if ($date === null) {
            return $fallback;
        }

        return $date->copy()->setTimezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H:i');
    }

    public function isPreviewableImage(string $path): bool
    {
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    public function isPreviewablePdf(string $path): bool
    {
        return strtolower(pathinfo($path, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function streamLocalDocument(string $path, string $downloadName): StreamedResponse
    {
        abort_unless(Storage::disk('local')->exists($path), 404, 'Dokumen tidak ditemukan pada penyimpanan.');

        $mimeType = Storage::disk('local')->mimeType($path) ?: 'application/octet-stream';
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', $downloadName) ?: 'dokumen';

        return Storage::disk('local')->response($path, $safeName, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.$safeName.'"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function formatDuration(float $hours): string
    {
        if ($hours < 1) {
            $minutes = max(1, (int) round($hours * 60));

            return $minutes.' menit';
        }

        if ($hours < 24) {
            return number_format($hours, 1, ',', '.').' jam';
        }

        $days = $hours / 24;

        return number_format($days, 1, ',', '.').' hari';
    }
}
