<?php

namespace App\Http\Controllers\Umkm;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UmkmNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $unreadCount = UserNotification::query()
            ->where('user_id', $request->user()->getKey())
            ->where('status_baca', false)
            ->count();
        $notifications = UserNotification::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('waktu')
            ->latest('notification_id')
            ->paginate(10);

        if ($request->boolean('partial')) {
            return view('umkm.partials.notifications-list', compact('notifications', 'unreadCount'));
        }

        return view('umkm.notifications', [
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
        ]);
    }

    public function markRead(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->getKey(), 404);
        $notification->update(['status_baca' => true]);

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }
}
