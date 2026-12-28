<?php

namespace App\Services\Admin;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class AdminNotificationService
{
    /**
     * Send a persistent notification to all active Admin accounts,
     * deduplicating by optional dedupe_key.
     */
    public function notifyAdmins(
        string $jenis,
        string $judul,
        string $isi,
        string $senderRole = 'sistem',
        ?string $targetUrl = null,
        ?string $dedupeKey = null,
    ): void {
        $admins = User::query()
            ->where('status_akun', 'aktif')
            ->whereHas('roles', fn (Builder $query) => $query->where('nama_role', 'admin'))
            ->get(['user_id']);

        if ($admins->isEmpty()) {
            return;
        }

        $hasSenderRole = Schema::hasColumn('notifications', 'sender_role');
        $hasTargetUrl = Schema::hasColumn('notifications', 'target_url');
        $hasDedupeKey = Schema::hasColumn('notifications', 'dedupe_key');
        $now = now();

        foreach ($admins as $admin) {
            if ($dedupeKey !== null && $hasDedupeKey) {
                $alreadyExists = UserNotification::query()
                    ->where('user_id', $admin->getKey())
                    ->where('dedupe_key', $dedupeKey)
                    ->where('status_baca', false)
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }
            }

            $payload = [
                'user_id' => $admin->getKey(),
                'jenis' => $jenis,
                'judul' => $judul,
                'isi' => $isi,
                'status_baca' => false,
                'waktu' => $now,
            ];

            if ($hasSenderRole) {
                $payload['sender_role'] = $senderRole;
            }
            if ($hasTargetUrl) {
                $payload['target_url'] = $targetUrl;
            }
            if ($hasDedupeKey && $dedupeKey !== null) {
                $payload['dedupe_key'] = $dedupeKey;
            }

            UserNotification::query()->create($payload);
        }
    }
}
