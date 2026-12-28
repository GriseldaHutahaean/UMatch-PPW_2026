<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Investment;
use App\Models\Order;
use App\Models\User;
use App\Services\Admin\AdminConsoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PlatformReportController extends Controller
{
    public function __construct(private readonly AdminConsoleService $consoleService) {}

    public function index(Request $request): View|JsonResponse
    {
        [$start, $end] = $this->resolvePeriod($request);
        $report = $this->buildReportData($start, $end);
        $sidebarCounts = $this->consoleService->sidebarCounts();

        if ($request->expectsJson() || $request->boolean('partial')) {
            return response()->json([
                'report' => $report,
                'sidebar_counts' => $sidebarCounts,
                'updated_at' => now('Asia/Jakarta')->format('H:i:s'),
            ]);
        }

        /** @var User $admin */
        $admin = auth()->user();

        return view('admin.reports', [
            'admin' => $admin,
            'offerHistory' => DB::table('investment_offer_history as history')
                ->join('investment_offers as offers', 'offers.offer_id', '=', 'history.offer_id')
                ->join('umkm_profiles as shops', 'shops.umkm_profile_id', '=', 'offers.umkm_profile_id')
                ->leftJoin('users as actors', 'actors.user_id', '=', 'history.user_id')
                ->select('history.*', 'shops.nama_usaha', 'actors.nama')
                ->orderByDesc('history.id')->paginate(20, ['*'], 'riwayat')->withQueryString(),
            'sidebarCounts' => $sidebarCounts,
            'report' => $report,
            'filters' => [
                'start_date' => $start->format('Y-m-d'),
                'end_date' => $end->format('Y-m-d'),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        [$start, $end] = $this->resolvePeriod($request);
        $report = $this->buildReportData($start, $end);

        $filename = sprintf('umatch-laporan-platform-%s-sd-%s.csv', $start->format('Ymd'), $end->format('Ymd'));

        return response()->streamDownload(function () use ($report, $start, $end): void {
            $handle = fopen('php://output', 'w');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for Excel compatibility
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['Laporan Platform UMatch']);
            fputcsv($handle, ['Periode', $start->format('d M Y').' - '.$end->format('d M Y')]);
            fputcsv($handle, []);

            fputcsv($handle, ['Ringkasan Kumulatif Platform', 'Nilai', 'Keterangan']);
            fputcsv($handle, ['Total Pengguna', $report['summary']['total_users'], 'Akun non-admin terdaftar']);
            fputcsv($handle, ['Total Nilai Investasi Selesai', $report['summary']['completed_investment_formatted'], 'Akumulasi investasi selesai']);
            fputcsv($handle, []);

            fputcsv($handle, ['Metrik Aktivitas Periode Terpilih', 'Total Periode Ini', 'Periode Sebelumnya', 'Perubahan']);
            foreach ($report['activity_rows'] as $row) {
                fputcsv($handle, [
                    $row['metric'],
                    $row['total_formatted'],
                    $row['previous_formatted'],
                    $row['change_label'],
                ]);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolvePeriod(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $now = now('Asia/Jakarta');
        $end = isset($validated['end_date'])
            ? Carbon::parse($validated['end_date'], 'Asia/Jakarta')->endOfDay()
            : $now->copy()->endOfDay();

        $start = isset($validated['start_date'])
            ? Carbon::parse($validated['start_date'], 'Asia/Jakarta')->startOfDay()
            : $end->copy()->subDays(29)->startOfDay();

        return [$start, $end];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildReportData(Carbon $start, Carbon $end): array
    {
        $durationDays = max(1, (int) $start->copy()->startOfDay()->diffInDays($end->copy()->startOfDay()) + 1);
        $prevEnd = $start->copy()->subSecond();
        $prevStart = $start->copy()->subDays($durationDays)->startOfDay();

        // Cumulative Summary Indicators
        $totalUsers = User::query()->whereNull('username_admin')->count();
        $completedInvestmentTotal = (float) Investment::query()
            ->whereRaw('LOWER(status_investasi) IN (?, ?, ?, ?)', ['selesai', 'completed', 'active', 'aktif'])
            ->sum('nominal');

        // Role Distribution (filtered by registration date within selected period)
        $customersInPeriod = $this->countRoleUsers('customer', 'customerProfile', $start, $end);
        $umkmInPeriod = $this->countRoleUsers('umkm', 'umkmProfile', $start, $end);
        $investorInPeriod = $this->countRoleUsers('investor', 'investorProfile', $start, $end);

        $customersPrev = $this->countRoleUsers('customer', 'customerProfile', $prevStart, $prevEnd);
        $umkmPrev = $this->countRoleUsers('umkm', 'umkmProfile', $prevStart, $prevEnd);
        $investorPrev = $this->countRoleUsers('investor', 'investorProfile', $prevStart, $prevEnd);

        $ordersInPeriod = Order::query()->whereBetween('tanggal_pesanan', [$start, $end])->count();
        $ordersPrev = Order::query()->whereBetween('tanggal_pesanan', [$prevStart, $prevEnd])->count();

        $investmentsInPeriod = Investment::query()
            ->whereRaw('LOWER(status_investasi) IN (?, ?, ?, ?)', ['selesai', 'completed', 'active', 'aktif'])
            ->whereBetween('tanggal_investasi', [$start, $end])
            ->count();
        $investmentsPrev = Investment::query()
            ->whereRaw('LOWER(status_investasi) IN (?, ?, ?, ?)', ['selesai', 'completed', 'active', 'aktif'])
            ->whereBetween('tanggal_investasi', [$prevStart, $prevEnd])
            ->count();

        $maxRoleCount = max(1, $customersInPeriod, $umkmInPeriod, $investorInPeriod);

        return [
            'period_label' => $start->format('d M Y').' – '.$end->format('d M Y'),
            'summary' => [
                'total_users' => $totalUsers,
                'total_users_formatted' => number_format($totalUsers, 0, ',', '.'),
                'completed_investment_total' => $completedInvestmentTotal,
                'completed_investment_formatted' => 'Rp '.number_format($completedInvestmentTotal, 0, ',', '.'),
            ],
            'role_chart' => [
                [
                    'label' => 'Customer',
                    'count' => $customersInPeriod,
                    'count_formatted' => number_format($customersInPeriod, 0, ',', '.'),
                    'width_percent' => round(($customersInPeriod / $maxRoleCount) * 100, 1),
                    'bar_class' => 'bg-[#009e91]',
                ],
                [
                    'label' => 'UMKM',
                    'count' => $umkmInPeriod,
                    'count_formatted' => number_format($umkmInPeriod, 0, ',', '.'),
                    'width_percent' => round(($umkmInPeriod / $maxRoleCount) * 100, 1),
                    'bar_class' => 'bg-emerald-600',
                ],
                [
                    'label' => 'Investor',
                    'count' => $investorInPeriod,
                    'count_formatted' => number_format($investorInPeriod, 0, ',', '.'),
                    'width_percent' => round(($investorInPeriod / $maxRoleCount) * 100, 1),
                    'bar_class' => 'bg-blue-600',
                ],
            ],
            'activity_rows' => [
                $this->buildActivityRow('Akun Customer', $customersInPeriod, $customersPrev),
                $this->buildActivityRow('Akun UMKM', $umkmInPeriod, $umkmPrev),
                $this->buildActivityRow('Akun Investor', $investorInPeriod, $investorPrev),
                $this->buildActivityRow('Pesanan dan Transaksi', $ordersInPeriod, $ordersPrev),
                $this->buildActivityRow('Investasi Selesai', $investmentsInPeriod, $investmentsPrev),
            ],
        ];
    }

    private function countRoleUsers(string $roleName, string $relation, Carbon $start, Carbon $end): int
    {
        return User::query()
            ->whereNull('username_admin')
            ->whereBetween('created_at', [$start, $end])
            ->where(function ($query) use ($roleName, $relation): void {
                $query->whereHas('roles', fn ($r) => $r->where('nama_role', $roleName))
                    ->orWhereHas($relation);
            })
            ->count();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildActivityRow(string $metric, int $current, int $previous): array
    {
        if ($previous <= 0) {
            $changeLabel = 'N/A';
            $changeClass = 'text-slate-400';
        } else {
            $pct = round((($current - $previous) / $previous) * 100, 1);
            $prefix = $pct > 0 ? '+' : '';
            $changeLabel = $prefix.number_format($pct, 1, ',', '.').'%';
            $changeClass = $pct > 0 ? 'text-emerald-600' : ($pct < 0 ? 'text-rose-600' : 'text-slate-500');
        }

        return [
            'metric' => $metric,
            'total' => $current,
            'total_formatted' => number_format($current, 0, ',', '.'),
            'previous' => $previous,
            'previous_formatted' => number_format($previous, 0, ',', '.'),
            'change_label' => $changeLabel,
            'change_class' => $changeClass,
        ];
    }
}
