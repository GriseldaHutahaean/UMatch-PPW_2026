<?php

namespace App\Http\Controllers\Shared;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderChatController extends Controller
{
    public function customerShow(Request $request, Order $order): View
    {
        $order = $this->customerOrder($request->user(), $order);

        return view('customer.orders.chat', [
            'user' => $request->user(),
            'activeRoles' => $this->activeRoles($request->user()),
            'order' => $order,
            'messages' => $order->messages,
        ]);
    }

    public function customerStore(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $order = $this->customerOrder($request->user(), $order);
        $order->messages()->create([
            'sender_id' => $request->user()->getKey(),
            'message' => trim($validated['message']),
            'sent_at' => now(),
        ]);

        return redirect()->route('customer.orders.chat', $order)
            ->with('status', 'Pesan berhasil dikirim ke UMKM.');
    }

    public function umkmIndex(Request $request): View
    {
        $profile = $request->user()->umkmProfile;
        abort_if($profile === null, 404);

        $orders = $profile->orders()
            ->whereHas('messages')
            ->with(['customerProfile.user', 'latestMessage'])
            ->withCount('messages')
            ->orderByDesc('tanggal_pesanan')
            ->paginate(15);

        return view('umkm.order-chats.index', ['orders' => $orders]);
    }

    public function umkmShow(Request $request, Order $order): View
    {
        $order = $this->umkmOrder($request->user(), $order);

        return view('umkm.orders.chat', [
            'order' => $order,
            'messages' => $order->messages,
        ]);
    }

    public function umkmStore(Request $request, Order $order): RedirectResponse
    {
        $validated = $request->validate([
            'message' => ['required', 'string', 'max:2000'],
        ]);
        $order = $this->umkmOrder($request->user(), $order);
        $order->messages()->create([
            'sender_id' => $request->user()->getKey(),
            'message' => trim($validated['message']),
            'sent_at' => now(),
        ]);

        return redirect()->route('umkm.orders.chat', $order)
            ->with('status', 'Balasan berhasil dikirim ke Customer.');
    }

    private function customerOrder(User $user, Order $order): Order
    {
        $profile = $user->customerProfile;
        abort_if($profile === null, 404);

        return $profile->orders()
            ->with(['umkmProfile', 'messages.sender'])
            ->whereKey($order->getKey())
            ->firstOrFail();
    }

    private function umkmOrder(User $user, Order $order): Order
    {
        $profile = $user->umkmProfile;
        abort_if($profile === null, 404);

        return $profile->orders()
            ->with(['customerProfile.user', 'messages.sender'])
            ->whereKey($order->getKey())
            ->firstOrFail();
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
