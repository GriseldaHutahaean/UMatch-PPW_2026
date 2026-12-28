<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Http\Requests\Investor\UpdateInvestmentReturnRequest;
use App\Models\Investment;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Portofolio dan return investasi. Pembayaran dan pencatatan investasi ada di
 * InvestorPaymentController.
 */
class InvestorPortfolioController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', 'string', Rule::in(['aktif', 'selesai'])],
        ]);

        $status = $validated['status'] ?? null;

        $investments = Investment::query()
            ->with('offer.umkmProfile')
            ->whereHas('offer.investorProfile', fn ($query) => $query->where('user_id', $request->user()->getKey()))
            ->latest('tanggal_investasi')
            ->get();

        $totalInvested = (float) $investments->sum('nominal');
        $totalReturn = (float) $investments->sum('return_diterima');

        return view('investor.portfolio', [
            'investments' => $status ? $investments->where('status_investasi', $status) : $investments,
            'totalInvestments' => $investments->count(),
            'statusCounts' => $investments->countBy('status_investasi'),
            'status' => $status,
            'totalInvested' => $totalInvested,
            'totalReturn' => $totalReturn,
            'returnPercentage' => $totalInvested > 0 ? round($totalReturn / $totalInvested * 100, 1) : 0.0,
            'fundedUmkmCount' => $investments->pluck('offer.umkm_profile_id')->unique()->count(),
            'allocations' => $investments
                ->groupBy('offer.umkm_profile_id')
                ->map(fn ($group) => [
                    'name' => $group->first()->offer->umkmProfile->nama_usaha,
                    'amount' => (float) $group->sum('nominal'),
                    'percentage' => $totalInvested > 0 ? (int) round($group->sum('nominal') / $totalInvested * 100) : 0,
                ])
                ->sortByDesc('amount')
                ->values(),
        ]);
    }

    /**
     * Investor mencatat total return yang sudah ia terima dari investasi yang
     * masih aktif, dan boleh menandai investasi selesai sekaligus.
     */
    public function updateReturn(UpdateInvestmentReturnRequest $request, Investment $investment): RedirectResponse
    {
        $investment->loadMissing('offer.investorProfile', 'offer.umkmProfile');

        abort_unless((int) $investment->offer->investorProfile->user_id === (int) $request->user()->getKey(), 404);

        if ($investment->status_investasi !== 'aktif') {
            return redirect()->route('investor.portfolio')->with('error', 'Investasi yang sudah selesai tidak bisa diubah lagi.');
        }

        $investment->update([
            'return_diterima' => $request->validated('return_diterima'),
            'status_investasi' => $request->boolean('tandai_selesai') ? 'selesai' : 'aktif',
        ]);

        $message = $investment->status_investasi === 'selesai'
            ? "Return dicatat dan investasi di {$investment->offer->umkmProfile->nama_usaha} ditandai selesai."
            : "Return investasi di {$investment->offer->umkmProfile->nama_usaha} berhasil dicatat.";

        return redirect()->route('investor.portfolio')->with('status', $message);
    }
}
