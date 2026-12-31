<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Investment;
use App\Models\Order;
use App\Models\Product;
use App\Models\UmkmProfile;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(): View
    {
        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.dashboard', [
            'admin' => $admin,
            'metrics' => $this->buildMetrics(),
        ]);
    }

    public function metrics(): JsonResponse
    {
        return response()->json($this->buildMetrics());
    }

    /**
     * Compute real-time platform metrics directly from database records.
     *
     * @return array<string, mixed>
     */
    public function buildMetrics(): array
    {
        $startOfMonth = now()->startOfMonth();

        $userMetrics = User::query()
            ->leftJoin('user_roles', 'user_roles.user_id', '=', 'users.user_id')
            ->leftJoin('roles', 'roles.role_id', '=', 'user_roles.role_id')
            ->leftJoin('customer_profiles', 'customer_profiles.user_id', '=', 'users.user_id')
            ->leftJoin('umkm_profiles', 'umkm_profiles.user_id', '=', 'users.user_id')
            ->leftJoin('investor_profiles', 'investor_profiles.user_id', '=', 'users.user_id')
            ->whereNull('users.username_admin')
            ->selectRaw('COUNT(DISTINCT users.user_id) as total_users')
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.created_at < ? THEN users.user_id END) as users_before_this_month', [$startOfMonth])
            ->selectRaw('COUNT(DISTINCT CASE WHEN users.created_at >= ? THEN users.user_id END) as users_this_month', [$startOfMonth])
            ->selectRaw("COUNT(DISTINCT CASE WHEN roles.nama_role = 'customer' OR customer_profiles.user_id IS NOT NULL THEN users.user_id END) as total_customers")
            ->selectRaw("COUNT(DISTINCT CASE WHEN roles.nama_role = 'umkm' OR umkm_profiles.user_id IS NOT NULL THEN users.user_id END) as total_umkm")
            ->selectRaw("COUNT(DISTINCT CASE WHEN roles.nama_role = 'investor' OR investor_profiles.user_id IS NOT NULL THEN users.user_id END) as total_investor")
            ->first();

        $totalUsers = (int) $userMetrics->total_users;
        $usersBeforeThisMonth = (int) $userMetrics->users_before_this_month;
        $usersThisMonth = (int) $userMetrics->users_this_month;
        $totalCustomers = (int) $userMetrics->total_customers;
        $totalUmkm = (int) $userMetrics->total_umkm;
        $totalInvestor = (int) $userMetrics->total_investor;

        if ($usersBeforeThisMonth > 0) {
            $growthPercent = round(($usersThisMonth / $usersBeforeThisMonth) * 100, 1);
            $usersGrowthText = '+'.number_format($growthPercent, 1, ',', '.').'% bulan ini';
        } else {
            $usersGrowthText = '+'.number_format($usersThisMonth, 0, ',', '.').' baru bulan ini';
        }

        $customerShare = $totalUsers > 0
            ? number_format(($totalCustomers / $totalUsers) * 100, 1, ',', '.').'% pengguna'
            : '0% pengguna';

        $pendingProducts = Product::query()
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingSocialPosts = DB::table('social_posts')
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingUmkmKyb = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?, ?, ?)', ['pending', 'menunggu', 'under_review', 'sedang_ditinjau'])
            ->count();

        $pendingContentModeration = $pendingProducts + $pendingSocialPosts;

        $totalOrders = Order::query()->count();
        $totalInvestmentNominal = (float) Investment::query()->sum('nominal');

        return [
            'total_users' => $totalUsers,
            'total_users_formatted' => number_format($totalUsers, 0, ',', '.'),
            'users_growth_text' => $usersGrowthText,
            'total_customers' => $totalCustomers,
            'total_customers_formatted' => number_format($totalCustomers, 0, ',', '.'),
            'customer_share_text' => $customerShare,
            'total_umkm' => $totalUmkm,
            'total_umkm_formatted' => number_format($totalUmkm, 0, ',', '.'),
            'total_investor' => $totalInvestor,
            'total_investor_formatted' => number_format($totalInvestor, 0, ',', '.'),
            'pending_umkm_kyb' => $pendingUmkmKyb,
            'pending_umkm_kyb_formatted' => number_format($pendingUmkmKyb, 0, ',', '.'),
            'pending_content_moderation' => $pendingContentModeration,
            'pending_content_moderation_formatted' => number_format($pendingContentModeration, 0, ',', '.'),
            'total_orders' => $totalOrders,
            'total_orders_formatted' => number_format($totalOrders, 0, ',', '.'),
            'total_investment_nominal' => $totalInvestmentNominal,
            'total_investment_formatted' => $this->formatRupiahShort($totalInvestmentNominal),
            'updated_at' => now()->format('H:i:s'),
        ];
    }

    private function formatRupiahShort(float $amount): string
    {
        if ($amount >= 1_000_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($amount / 1_000_000_000, 1, ',', '.'), '0'), ',').' M';
        }

        if ($amount >= 1_000_000) {
            return 'Rp '.rtrim(rtrim(number_format($amount / 1_000_000, 1, ',', '.'), '0'), ',').' jt';
        }

        return 'Rp '.number_format($amount, 0, ',', '.');
    }
}
