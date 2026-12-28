<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class InvestorNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $notifications = UserNotification::query()
            ->where('user_id', $request->user()->getKey())
            ->latest('waktu')
            ->latest('notification_id')
            ->paginate(10);

        return view('investor.notifications', ['notifications' => $notifications]);
    }

    public function markAsRead(Request $request, UserNotification $notification): RedirectResponse
    {
        abort_unless((int) $notification->user_id === (int) $request->user()->getKey(), 404);

        $notification->update(['status_baca' => true]);

        return back();
    }

    public function markAllAsRead(Request $request): RedirectResponse
    {
        UserNotification::query()
            ->where('user_id', $request->user()->getKey())
            ->where('status_baca', false)
            ->update(['status_baca' => true]);

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
