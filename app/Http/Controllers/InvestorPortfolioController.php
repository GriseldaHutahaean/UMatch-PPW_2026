<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateInvestmentReturnRequest;
use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Portofolio dan return investasi, serta pencatatan investasi setelah tawaran
 * diterima UMKM (BPMN Gambar 3.8). Pembayaran hanya disimulasikan.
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

    /**
     * Mencatat investasi dari tawaran yang sudah diterima UMKM.
     */
    public function store(Request $request, InvestmentOffer $offer): RedirectResponse
    {
        $offer->loadMissing('investorProfile', 'umkmProfile');

        abort_unless((int) $offer->investorProfile->user_id === (int) $request->user()->getKey(), 404);

        $recorded = DB::transaction(function () use ($offer): bool {
            $lockedOffer = InvestmentOffer::query()->whereKey($offer->getKey())->lockForUpdate()->firstOrFail();

            if ($lockedOffer->status_penawaran !== 'diterima' || $lockedOffer->investment()->exists()) {
                return false;
            }

            Investment::query()->create([
                'offer_id' => $lockedOffer->getKey(),
                'nominal' => $lockedOffer->jumlah_penawaran,
                'tanggal_investasi' => now(),
                'status_investasi' => 'aktif',
            ]);

            UserNotification::query()->create([
                'user_id' => $offer->investorProfile->user_id,
                'jenis' => 'investasi',
                'judul' => 'Investasi berhasil',
                'isi' => 'Investasi Rp '.number_format((float) $lockedOffer->jumlah_penawaran, 0, ',', '.')." di {$offer->umkmProfile->nama_usaha} berhasil dicatat ke portofoliomu.",
                'status_baca' => false,
                'waktu' => now(),
            ]);

            return true;
        });

        if (! $recorded) {
            return redirect()->route('investor.offers')->with('error', 'Tawaran ini tidak dapat diinvestasikan. Pastikan tawaran sudah diterima dan belum diinvestasikan.');
        }

        return redirect()->route('investor.portfolio')->with('status', 'Investasi berhasil dicatat ke portofoliomu.');
    }
}
