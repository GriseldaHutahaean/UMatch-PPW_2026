<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Models\UmkmProfile;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;

/**
 * Detail UMKM yang membuka pendanaan untuk investor: profil, ringkasan keuangan, kondisi
 * stok, dan katalog produk. Data berasal dari pencatatan UMKM di modul UMKM.
 */
class InvestorUmkmController extends Controller
{
    private const PERIODS = ['harian', 'mingguan', 'bulanan', 'tahunan'];

    /** Pilihan rentang grafik arus kas, dalam bulan. */
    private const CASH_FLOW_MONTHS = [3, 6, 12];

    private const DEFAULT_CASH_FLOW_MONTHS = 6;

    public function show(Request $request, UmkmProfile $umkm): View|JsonResponse
    {
        abort_unless($umkm->terima_investasi, 404);
        if ($request->expectsJson()) {
            return response()->json($umkm->fundingCapacity())->header('Cache-Control', 'private, no-store');
        }
        $validated = $request->validate([
            'periode' => ['nullable', 'string', Rule::in(self::PERIODS)],
            'rentang' => ['nullable', 'integer', Rule::in(self::CASH_FLOW_MONTHS)],
        ]);

        $period = $validated['periode'] ?? 'bulanan';
        $cashFlowMonths = (int) ($validated['rentang'] ?? self::DEFAULT_CASH_FLOW_MONTHS);
        [$from, $to] = $this->rangeOf($period);

        $investorProfile = $request->user()->investorProfile;

        $products = $umkm->products()
            ->published()
            ->with('category')
            ->orderByDesc('product_id')
            ->get();
        $stockProducts = $products->sortBy([['jumlah_stok', 'asc'], ['nama_produk', 'asc']])->values();

        return view('investor.umkms.show', [
            'umkm' => $umkm->load('user'),
            'products' => $products,
            'periods' => self::PERIODS,
            'period' => $period,
            'periodLabel' => $this->labelOf($period, $from, $to),
            'summary' => $umkm->financialSummary($from, $to),
            'expenseDistribution' => $this->expenseDistribution($umkm, $from, $to),
            'cashFlow' => $this->cashFlow($umkm, $cashFlowMonths),
            'cashFlowMonths' => $cashFlowMonths,
            'cashFlowRanges' => self::CASH_FLOW_MONTHS,
            'stockProducts' => $stockProducts,
            'stockCounts' => $stockProducts->countBy(fn ($product) => $product->stockStatus()),
            'investorProfile' => $investorProfile,
            'capacity' => $umkm->fundingCapacity(),
            'pendingOffer' => $investorProfile?->offers()
                ->where('umkm_profile_id', $umkm->getKey())
                ->whereIn('status_penawaran', ['menunggu', 'negosiasi'])
                ->first(),
        ]);
    }

    /**
     * Rentang periode yang sama dengan Laporan Usaha di modul UMKM.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    private function rangeOf(string $period): array
    {
        $now = now();

        return match ($period) {
            'harian' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'mingguan' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'tahunan' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };
    }

    private function labelOf(string $period, Carbon $from, Carbon $to): string
    {
        return match ($period) {
            'harian' => $from->locale('id')->translatedFormat('d M Y'),
            'mingguan' => $from->locale('id')->translatedFormat('d M').' – '.$to->locale('id')->translatedFormat('d M Y'),
            'tahunan' => $from->format('Y'),
            default => $from->locale('id')->translatedFormat('F Y'),
        };
    }

    /**
     * Lima pos pengeluaran terbesar pada periode, dengan persentase dari total pengeluaran.
     *
     * @return Collection<int, array{label: string, total: float, percentage: int}>
     */
    private function expenseDistribution(UmkmProfile $umkm, Carbon $from, Carbon $to): Collection
    {
        $expenses = $umkm->financialTransactions()
            ->where('jenis', 'pengeluaran')
            ->whereDate('tanggal', '>=', $from->toDateString())
            ->whereDate('tanggal', '<=', $to->toDateString())
            ->with('category')
            ->get();
        $totalExpense = (float) $expenses->sum('nominal');

        return $expenses
            ->groupBy('fin_category_id')
            ->map(fn (Collection $items): array => [
                'label' => $items->first()->category?->nama_kategori ?? 'Tanpa kategori',
                'total' => (float) $items->sum('nominal'),
                'percentage' => $totalExpense > 0 ? (int) round($items->sum('nominal') / $totalExpense * 100) : 0,
            ])
            ->sortByDesc('total')
            ->take(5)
            ->values();
    }

    /**
     * Pemasukan dan pengeluaran per bulan selama enam bulan terakhir, beserta tinggi batang (%).
     *
     * @return Collection<int, array{month: string, income: float, expense: float, incomeHeight: int, expenseHeight: int}>
     */
    private function cashFlow(UmkmProfile $umkm, int $monthCount): Collection
    {
        $start = now()->startOfMonth()->subMonths($monthCount - 1);
        $transactions = $umkm->financialTransactions()
            ->where('tanggal', '>=', $start->toDateString())
            ->get(['tanggal', 'jenis', 'nominal'])
            ->groupBy(fn ($transaction) => $transaction->tanggal->format('Y-m'));

        $months = collect(range(0, $monthCount - 1))->map(function (int $offset) use ($start, $transactions): array {
            $month = $start->copy()->addMonths($offset);
            $items = $transactions->get($month->format('Y-m'), collect());

            return [
                'month' => $month->locale('id')->translatedFormat('M'),
                'income' => (float) $items->where('jenis', 'pemasukan')->sum('nominal'),
                'expense' => (float) $items->where('jenis', 'pengeluaran')->sum('nominal'),
            ];
        });
        $highest = max($months->max('income'), $months->max('expense'), 1.0);

        return $months->map(fn (array $month): array => $month + [
            'incomeHeight' => $month['income'] > 0 ? max(4, (int) round($month['income'] / $highest * 100)) : 0,
            'expenseHeight' => $month['expense'] > 0 ? max(4, (int) round($month['expense'] / $highest * 100)) : 0,
        ]);
    }
}
