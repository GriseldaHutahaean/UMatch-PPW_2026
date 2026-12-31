<?php

namespace App\Services\Admin;

use App\Models\Product;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use App\Models\VerificationLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AdminConsoleService
{
    public function sidebarCounts(): array
    {
        $pendingProducts = Product::query()
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingSocialPosts = DB::table('social_posts')
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingUmkmKyb = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?, ?, ?)', ['pending', 'menunggu', 'under_review', 'sedang_ditinjau'])
            ->count();

        return [
            'pending_umkm_kyb' => $pendingUmkmKyb,
            'pending_content_moderation' => $pendingProducts + $pendingSocialPosts,
        ];
    }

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
}
