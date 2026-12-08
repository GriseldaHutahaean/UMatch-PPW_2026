<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Investment;
use App\Models\InvestorProfile;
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
        $totalUsers = User::query()->whereNull('username_admin')->count();

        $startOfMonth = now()->startOfMonth();
        $usersBeforeThisMonth = User::query()
            ->whereNull('username_admin')
            ->where('created_at', '<', $startOfMonth)
            ->count();
        $usersThisMonth = User::query()
            ->whereNull('username_admin')
            ->where('created_at', '>=', $startOfMonth)
            ->count();

        if ($usersBeforeThisMonth > 0) {
            $growthPercent = round(($usersThisMonth / $usersBeforeThisMonth) * 100, 1);
            $usersGrowthText = '+'.number_format($growthPercent, 1, ',', '.').'% bulan ini';
        } else {
            $usersGrowthText = '+'.number_format($usersThisMonth, 0, ',', '.').' baru bulan ini';
        }

        $totalCustomers = $this->countUsersByRole('customer', 'customerProfile');
        $totalUmkm = $this->countUsersByRole('umkm', 'umkmProfile');
        $totalInvestor = $this->countUsersByRole('investor', 'investorProfile');

        $customerShare = $totalUsers > 0
            ? number_format(($totalCustomers / $totalUsers) * 100, 1, ',', '.').'% pengguna'
            : '0% pengguna';

        $verifiedUmkm = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['verified', 'terverifikasi'])
            ->count();

        $verifiedInvestor = InvestorProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['verified', 'terverifikasi'])
            ->count();

        $pendingUmkmKyb = UmkmProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingInvestorKyc = InvestorProfile::query()
            ->whereRaw('LOWER(status_verifikasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingProducts = Product::query()
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
            ->count();

        $pendingSocialPosts = DB::table('social_posts')
            ->whereRaw('LOWER(status_moderasi) IN (?, ?)', ['pending', 'menunggu'])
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
            'verified_umkm' => $verifiedUmkm,
            'verified_umkm_text' => number_format($verifiedUmkm, 0, ',', '.').' terverifikasi',
            'total_investor' => $totalInvestor,
            'total_investor_formatted' => number_format($totalInvestor, 0, ',', '.'),
            'verified_investor' => $verifiedInvestor,
            'verified_investor_text' => number_format($verifiedInvestor, 0, ',', '.').' terverifikasi',
            'pending_umkm_kyb' => $pendingUmkmKyb,
            'pending_umkm_kyb_formatted' => number_format($pendingUmkmKyb, 0, ',', '.'),
            'pending_investor_kyc' => $pendingInvestorKyc,
            'pending_investor_kyc_formatted' => number_format($pendingInvestorKyc, 0, ',', '.'),
            'pending_content_moderation' => $pendingContentModeration,
            'pending_content_moderation_formatted' => number_format($pendingContentModeration, 0, ',', '.'),
            'total_orders' => $totalOrders,
            'total_orders_formatted' => number_format($totalOrders, 0, ',', '.'),
            'total_investment_nominal' => $totalInvestmentNominal,
            'total_investment_formatted' => $this->formatRupiahShort($totalInvestmentNominal),
            'updated_at' => now()->format('H:i:s'),
        ];
    }

    private function countUsersByRole(string $roleName, string $profileRelation): int
    {
        return User::query()
            ->whereNull('username_admin')
            ->where(function ($query) use ($roleName, $profileRelation): void {
                $query->whereHas('roles', fn ($roleQuery) => $roleQuery->where('nama_role', $roleName))
                    ->orWhereHas($profileRelation);
            })
            ->count();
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
