<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerOrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->customerProfile;
        $status = $request->string('status')->toString();
        $orders = $profile?->orders()->with(['umkmProfile', 'payment'])->orderByDesc('tanggal_pesanan');

        if ($status !== '' && $orders !== null) {
            $knownStatuses = $profile->orders()->distinct()->pluck('status_pesanan');
            if ($knownStatuses->contains($status)) {
                $orders->where('status_pesanan', $status);
            }
        }

        return view('customer.orders.index', [
            'user' => $user,
            'activeRoles' => $this->activeRoles($user),
            'orders' => $orders?->paginate(10) ?? Order::query()->whereRaw('1 = 0')->paginate(10),
            'statuses' => $profile?->orders()->distinct()->orderBy('status_pesanan')->pluck('status_pesanan') ?? collect(),
            'selectedStatus' => $status,
        ]);
    }

    public function show(Request $request, Order $order): View
    {
        $profile = $request->user()->customerProfile;
        abort_if($profile === null, 404);

        $order = $profile->orders()->with(['items.product.category', 'umkmProfile', 'payment'])
            ->whereKey($order->getKey())->firstOrFail();

        return view('customer.orders.show', [
            'user' => $request->user(),
            'activeRoles' => $this->activeRoles($request->user()),
            'order' => $order,
        ]);
    }

    /** @return Collection<int, Role> */
    private function activeRoles(User $user): Collection
    {
        return $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get();
    }
}
