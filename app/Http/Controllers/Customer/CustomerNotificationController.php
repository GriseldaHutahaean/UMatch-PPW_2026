<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerNotificationController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('customer.notifications.index', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'notifications' => $user->customerNotifications()->orderByDesc('waktu')->paginate(15),
            'unreadCount' => $user->customerNotifications()->where('status_baca', false)->count(),
        ]);
    }

    public function markRead(Request $request, int $notificationId): RedirectResponse
    {
        $notification = $request->user()->customerNotifications()->whereKey($notificationId)->firstOrFail();
        $notification->update(['status_baca' => true]);

        return back()->with('status', 'Notifikasi ditandai sudah dibaca.');
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
