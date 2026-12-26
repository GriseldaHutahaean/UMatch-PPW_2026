<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class AdminNotificationController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filter' => ['nullable', 'string', Rule::in(['all', 'unread'])],
            'limit' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $adminId = (int) auth()->id();
        $filter = $validated['filter'] ?? 'all';
        $limit = (int) ($validated['limit'] ?? 10);

        $baseQuery = UserNotification::query()->where('user_id', $adminId);
        $unreadCount = (clone $baseQuery)->where('status_baca', false)->count();

        $listQuery = (clone $baseQuery)
            ->when($filter === 'unread', fn ($q) => $q->where('status_baca', false))
            ->orderByDesc('waktu')
            ->orderByDesc('notification_id');

        $totalMatching = (clone $listQuery)->count();
        $items = $listQuery->limit($limit)->get()
            ->map(fn (UserNotification $n): array => $this->formatNotification($n))
            ->values()
            ->all();

        return response()->json([
            'unread_count' => $unreadCount,
            'unread_badge' => $unreadCount > 99 ? '99+' : ($unreadCount > 0 ? (string) $unreadCount : ''),
            'total_count' => $totalMatching,
            'has_more' => $totalMatching > count($items),
            'notifications' => $items,
            'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
        ]);
    }

    public function markRead(UserNotification $notification): JsonResponse
    {
        abort_unless((int) $notification->user_id === (int) auth()->id(), 403);

        if (! $notification->status_baca) {
            $updates = ['status_baca' => true];
            if (Schema::hasColumn('notifications', 'read_at')) {
                $updates['read_at'] = now();
            }
            $notification->forceFill($updates)->save();
        }

        $unreadCount = UserNotification::query()
            ->where('user_id', auth()->id())
            ->where('status_baca', false)
            ->count();

        return response()->json([
            'message' => 'Notifikasi ditandai sudah dibaca.',
            'unread_count' => $unreadCount,
            'unread_badge' => $unreadCount > 99 ? '99+' : ($unreadCount > 0 ? (string) $unreadCount : ''),
        ]);
    }

    public function markAllRead(): JsonResponse
    {
        $updates = ['status_baca' => true];
        if (Schema::hasColumn('notifications', 'read_at')) {
            $updates['read_at'] = now();
        }

        UserNotification::query()
            ->where('user_id', auth()->id())
            ->where('status_baca', false)
            ->update($updates);

        return response()->json([
            'message' => 'Semua notifikasi telah ditandai dibaca.',
            'unread_count' => 0,
            'unread_badge' => '',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatNotification(UserNotification $n): array
    {
        $senderRole = $n->sender_role ?: $this->inferSenderRole($n->jenis);
        $sourceLabel = match ($senderRole) {
            'customer' => 'Customer',
            'umkm' => 'UMKM',
            'investor' => 'Investor',
            default => 'Sistem',
        };

        $targetUrl = $n->target_url ?: $this->inferTargetUrl($n->jenis);
        $dt = $n->waktu ? Carbon::parse($n->waktu)->timezone('Asia/Jakarta') : now('Asia/Jakarta');

        return [
            'id' => $n->getKey(),
            'jenis' => $n->jenis,
            'sender_role' => $senderRole,
            'source_label' => $sourceLabel,
            'judul' => $n->judul,
            'isi' => $n->isi,
            'target_url' => $targetUrl,
            'is_read' => (bool) $n->status_baca,
            'time_relative' => $this->formatRelativeTime($dt),
            'time_exact' => $dt->locale('id')->translatedFormat('d F Y, H:i'),
        ];
    }

    private function inferSenderRole(?string $jenis): string
    {
        return match (strtolower((string) $jenis)) {
            'kyc' => 'investor',
            'umkm_kyb', 'moderasi' => 'umkm',
            'transaksi_gagal', 'pesanan', 'pembayaran' => 'customer',
            default => 'sistem',
        };
    }

    private function inferTargetUrl(?string $jenis): ?string
    {
        return match (strtolower((string) $jenis)) {
            'kyc' => route('admin.investor-kyc'),
            'umkm_kyb' => route('admin.umkm-verification'),
            'moderasi' => route('admin.content-moderation'),
            'transaksi_gagal', 'sistem_flag', 'pesanan', 'pembayaran' => route('admin.transactions'),
            'promosi' => route('admin.promotions'),
            'pengumuman' => route('admin.announcements'),
            default => null,
        };
    }

    private function formatRelativeTime(Carbon $dt): string
    {
        $now = now('Asia/Jakarta');
        $diffSeconds = max(0, (int) $dt->diffInSeconds($now));

        if ($diffSeconds < 60) {
            return 'Baru saja';
        }

        $diffMinutes = (int) floor($diffSeconds / 60);
        if ($diffMinutes < 60) {
            return "{$diffMinutes} menit yang lalu";
        }

        if ($dt->isSameDay($now)) {
            $diffHours = (int) floor($diffMinutes / 60);

            return "{$diffHours} jam yang lalu";
        }

        if ($dt->isYesterday()) {
            return 'Kemarin';
        }

        return $dt->locale('id')->translatedFormat('d F Y');
    }
}
