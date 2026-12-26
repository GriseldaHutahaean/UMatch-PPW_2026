<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $profile = $user->customerProfile;
        $orders = $profile?->orders();
        $cart = $profile?->cart()->with('items.product')->first();

        return view('customer.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'activeRoles' => $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get(),
            'totalOrders' => $orders?->count() ?? 0,
            'processingOrders' => $orders?->whereNotIn('status_pesanan', ['selesai', 'completed', 'dibatalkan', 'cancelled'])->count() ?? 0,
            'completedOrders' => $profile?->orders()->whereIn('status_pesanan', ['selesai', 'completed'])->count() ?? 0,
            'cartCount' => $cart?->items->sum('jumlah') ?? 0,
            'favoriteCount' => $profile?->favorites()->count() ?? 0,
            'unreadNotifications' => $user->customerNotifications()->where('status_baca', false)->count(),
            'recentProducts' => Product::query()->availableForCustomers()
                ->with(['category', 'umkmProfile'])
                ->orderByDesc('product_id')->limit(4)->get(),
            'favoriteIds' => $profile?->favorites()->pluck('products.product_id') ?? collect(),
            'recentNotifications' => $user->customerNotifications()->orderByDesc('waktu')->limit(3)->get(),
            'activePromotions' => Promotion::query()->activeForCustomers()->limit(3)->get(),
        ]);
    }
}
