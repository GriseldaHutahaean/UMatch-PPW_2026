<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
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
        $orders = $profile?->orders()->selectRaw("
            COUNT(*) as total,
            COUNT(CASE WHEN status_pesanan NOT IN ('selesai','completed','dibatalkan','cancelled') THEN 1 END) as processing,
            COUNT(CASE WHEN status_pesanan IN ('selesai','completed') THEN 1 END) as completed
        ")->first();
        $favoriteIds = $profile?->favorites()->pluck('products.product_id') ?? collect();

        return view('customer.dashboard', [
            'user' => $user,
            'profile' => $profile,
            'activeRoles' => $user->roles()->whereIn('nama_role', array_keys(config('umatch.roles', [])))->get(),
            'totalOrders' => $orders?->total ?? 0,
            'processingOrders' => $orders?->processing ?? 0,
            'completedOrders' => $orders?->completed ?? 0,
            'cartCount' => $profile?->cart?->items()->sum('jumlah') ?? 0,
            'favoriteCount' => $favoriteIds->count(),
            'unreadNotifications' => $user->customerNotifications()->where('status_baca', false)->count(),
            'recentProducts' => Product::query()->availableForCustomers()
                ->with(['category', 'umkmProfile'])
                ->orderByDesc('product_id')->limit(4)->get(),
            'favoriteIds' => $favoriteIds,
            'recentNotifications' => $user->customerNotifications()->orderByDesc('waktu')->limit(3)->get(),
            'activePromotions' => Promotion::query()->activeForCustomers()->limit(3)->get(),
        ]);
    }
}
