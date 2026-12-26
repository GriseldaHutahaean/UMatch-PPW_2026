<?php

namespace App\Services;

use App\Models\UmkmProfile;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class UmkmDashboardMetrics
{
    /**
     * @return array{
     *     profile: UmkmProfile,
     *     monthRevenue: float,
     *     monthTransactions: int,
     *     previousMonthRevenue: float,
     *     revenueGrowth: ?float,
     *     totalOrders: int,
     *     totalCustomers: int,
     *     lowStockProducts: int,
     *     outOfStockProducts: int,
     *     weeklySales: list<array{day: string, amount: float, formatted: string, height: float}>,
     *     hasWeeklySales: bool,
     *     recentActivity: list<array{title: string, description: string, timestamp: string, isRead: bool}>,
     *     bestSellingProducts: list<array{name: string, quantity: int, revenue: float, photo: ?string, progress: int}>
     * }
     */
    public function for(UmkmProfile $profile): array
    {
        $now = Carbon::now('Asia/Jakarta');
        $paidOrders = DB::table('payments')
            ->join('orders', 'payments.order_id', '=', 'orders.order_id')
            ->where('orders.umkm_profile_id', $profile->getKey())
            ->where('payments.status_bayar', 'berhasil')
            ->whereNotNull('payments.tanggal_bayar')
            ->whereNotIn('orders.status_pesanan', ['dibatalkan', 'cancelled']);

        $monthStart = $now->copy()->startOfMonth()->utc();
        $monthEnd = $now->copy()->endOfMonth()->utc();
        $month = (clone $paidOrders)
            ->whereBetween('payments.tanggal_bayar', [$monthStart, $monthEnd])
            ->selectRaw('COUNT(DISTINCT payments.payment_id) as transactions, COALESCE(SUM(payments.jumlah_bayar), 0) as revenue')
            ->first();

        $previousMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth()->utc();
        $previousMonthEnd = $now->copy()->subMonthNoOverflow()->endOfMonth()->utc();
        $previousMonthRevenue = (float) (clone $paidOrders)
            ->whereBetween('payments.tanggal_bayar', [$previousMonthStart, $previousMonthEnd])
            ->sum('payments.jumlah_bayar');

        $stock = $profile->products()
            ->selectRaw('
                SUM(CASE WHEN jumlah_stok = 0 THEN 1 ELSE 0 END) as out_of_stock,
                SUM(CASE WHEN jumlah_stok > 0 AND jumlah_stok <= batas_minimum THEN 1 ELSE 0 END) as low_stock
            ')
            ->first();

        $totalCustomers = (clone $paidOrders)
            ->distinct()
            ->count('orders.customer_profile_id');

        $today = $now->copy()->startOfDay();
        $weekStart = $today->copy()->subDays(6);
        $weeklyPaymentRows = (clone $paidOrders)
            ->whereBetween('payments.tanggal_bayar', [$weekStart->copy()->utc(), $today->copy()->endOfDay()->utc()])
            ->get(['payments.tanggal_bayar', 'payments.jumlah_bayar']);

        $dailyRevenue = $weeklyPaymentRows
            ->groupBy(fn (object $payment): string => Carbon::parse($payment->tanggal_bayar, 'UTC')
                ->setTimezone('Asia/Jakarta')
                ->toDateString())
            ->map(fn (Collection $payments): float => (float) $payments->sum('jumlah_bayar'));

        $weekdayLabels = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min'];
        $weeklyTotals = collect(range(0, 6))
            ->map(function (int $offset) use ($weekStart, $dailyRevenue, $weekdayLabels): array {
                $date = $weekStart->copy()->addDays($offset);
                $amount = $dailyRevenue->get($date->toDateString(), 0.0);

                return [
                    'day' => $weekdayLabels[$date->isoWeekday()],
                    'amount' => $amount,
                    'formatted' => 'Rp '.number_format($amount, 0, ',', '.'),
                ];
            });
        $maxWeeklyRevenue = (float) $weeklyTotals->max('amount');
        $weeklySales = $weeklyTotals
            ->map(fn (array $day): array => [...$day, 'height' => $maxWeeklyRevenue > 0 ? ($day['amount'] / $maxWeeklyRevenue) * 100 : 0])
            ->all();

        $historyStart = $today->copy()->startOfMonth()->subMonths(5);
        $historyRows = (clone $paidOrders)->whereBetween('tanggal_bayar', [$historyStart->copy()->utc(), $now->copy()->utc()])
            ->get(['tanggal_bayar', 'jumlah_bayar']);
        $periodSales = [];
        foreach (['Mingguan' => 'o-W', 'Bulanan' => 'Y-m'] as $label => $format) {
            $amounts = $historyRows->groupBy(fn (object $row): string => Carbon::parse($row->tanggal_bayar, 'UTC')->timezone('Asia/Jakarta')->format($format))
                ->map(fn (Collection $rows): float => (float) $rows->sum('jumlah_bayar'));
            for ($offset = 5; $offset >= 0; $offset--) {
                $date = $label === 'Mingguan' ? $today->copy()->startOfWeek()->subWeeks($offset) : $today->copy()->startOfMonth()->subMonths($offset);
                $periodSales[$label][$date->format('d M Y')] = $amounts->get($date->format($format), 0);
            }
        }
        $orderCounts = $profile->orders()->selectRaw('status_pesanan, count(*) as jumlah')->groupBy('status_pesanan')->pluck('jumlah', 'status_pesanan');

        $bestSellingProducts = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.product_id')
            ->join('orders', 'order_items.order_id', '=', 'orders.order_id')
            ->join('payments', 'payments.order_id', '=', 'orders.order_id')
            ->where('products.umkm_profile_id', $profile->getKey())
            ->where('orders.umkm_profile_id', $profile->getKey())
            ->where('payments.status_bayar', 'berhasil')
            ->whereNotNull('payments.tanggal_bayar')
            ->whereNotIn('orders.status_pesanan', ['dibatalkan', 'cancelled'])
            ->groupBy('products.product_id', 'products.nama_produk', 'products.foto')
            ->selectRaw('
                products.product_id,
                products.nama_produk,
                products.foto,
                SUM(order_items.jumlah) as quantity,
                SUM(order_items.jumlah * order_items.harga_saat_pesan) as revenue
            ')
            ->orderByDesc('quantity')
            ->orderBy('products.product_id')
            ->limit(5)
            ->get();
        $topProductQuantity = (int) ($bestSellingProducts->first()->quantity ?? 0);
        $recentActivity = DB::table('notifications')
            ->where('user_id', $profile->user_id)
            ->latest('waktu')
            ->latest('notification_id')
            ->limit(5)
            ->get(['judul', 'isi', 'waktu', 'status_baca'])
            ->map(fn (object $notification): array => [
                'title' => $notification->judul,
                'description' => $notification->isi,
                'timestamp' => $notification->waktu,
                'isRead' => (bool) $notification->status_baca,
            ])
            ->all();

        return [
            'profile' => $profile->loadMissing('user'),
            'monthRevenue' => (float) ($month->revenue ?? 0),
            'monthTransactions' => (int) ($month->transactions ?? 0),
            'previousMonthRevenue' => $previousMonthRevenue,
            'revenueGrowth' => $previousMonthRevenue > 0
                ? (((float) ($month->revenue ?? 0) - $previousMonthRevenue) / $previousMonthRevenue) * 100
                : null,
            'totalOrders' => $profile->orders()->count(),
            'totalCustomers' => $totalCustomers,
            'lowStockProducts' => (int) ($stock->low_stock ?? 0),
            'outOfStockProducts' => (int) ($stock->out_of_stock ?? 0),
            'periodSales' => $periodSales,
            'orderCounts' => $orderCounts,
            'weeklySales' => $weeklySales,
            'hasWeeklySales' => $weeklyPaymentRows->isNotEmpty(),
            'recentActivity' => $recentActivity,
            'bestSellingProducts' => $bestSellingProducts
                ->map(fn (object $product): array => [
                    'name' => $product->nama_produk,
                    'quantity' => (int) $product->quantity,
                    'revenue' => (float) $product->revenue,
                    'photo' => $product->foto,
                    'progress' => $topProductQuantity > 0 ? (int) round(((int) $product->quantity / $topProductQuantity) * 100) : 0,
                ])
                ->all(),
        ];
    }
}
