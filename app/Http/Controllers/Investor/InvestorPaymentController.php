<?php

namespace App\Http\Controllers\Investor;

use App\Http\Controllers\Controller;
use App\Models\InvestmentOffer;
use App\Models\InvestmentPayment;
use App\Services\Investor\InvestmentPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Pembayaran investasi dari tawaran yang sudah diterima UMKM
 * (BPMN Gambar 3.8). Memakai Midtrans Snap Sandbox; tanpa kunci Sandbox,
 * lingkungan lokal memakai pembayaran simulasi.
 */
class InvestorPaymentController extends Controller
{
    public function __construct(private InvestmentPaymentService $payments) {}

    /**
     * Memulai pembayaran: ke halaman Midtrans, atau langsung dicatat pada mode simulasi.
     */
    public function store(Request $request, InvestmentOffer $offer): RedirectResponse
    {
        $offer->loadMissing('investorProfile', 'umkmProfile');

        abort_unless((int) $offer->investorProfile->user_id === (int) $request->user()->getKey(), 404);

        if ($offer->status_penawaran !== 'diterima' || $offer->investment()->exists()) {
            return $this->cannotInvest();
        }

        $mode = $this->payments->mode();

        if ($mode === 'simulasi') {
            return $this->payments->recordInvestment($offer)
                ? redirect()->route('investor.portfolio')->with('status', 'Investasi berhasil dicatat ke portofoliomu.')
                : $this->cannotInvest();
        }

        if ($mode === 'tidak-tersedia') {
            return redirect()->route('investor.offers')->with('error', 'Pembayaran investasi belum tersedia. Hubungi admin UMatch.');
        }

        try {
            $payment = $this->payments->start($offer);
        } catch (ValidationException $exception) {
            return redirect()->route('investor.offers')->with('error', $exception->errors()['pembayaran'][0] ?? 'Pembayaran belum bisa dimulai.');
        }

        return redirect()->away($payment->redirect_url);
    }

    /**
     * Tujuan kembali dari halaman pembayaran Midtrans.
     */
    public function finish(Request $request): RedirectResponse
    {
        $reference = $request->validate(['order_id' => ['required', 'string', 'max:50']])['order_id'];

        $payment = InvestmentPayment::query()->where('gateway_order_id', $reference)->firstOrFail();

        return $this->outcome($this->syncOwned($request, $payment));
    }

    /**
     * Memeriksa ulang status pembayaran yang masih pending.
     */
    public function check(Request $request, InvestmentPayment $payment): RedirectResponse
    {
        return $this->outcome($this->syncOwned($request, $payment));
    }

    private function syncOwned(Request $request, InvestmentPayment $payment): InvestmentPayment
    {
        $payment->loadMissing('offer.investorProfile');

        abort_unless((int) $payment->offer->investorProfile->user_id === (int) $request->user()->getKey(), 404);

        return $this->payments->sync($payment);
    }

    private function outcome(InvestmentPayment $payment): RedirectResponse
    {
        return match ($payment->status_bayar) {
            'berhasil' => redirect()->route('investor.portfolio')->with('status', 'Pembayaran berhasil. Investasimu sudah tercatat di portofolio.'),
            'pending' => redirect()->route('investor.offers')->with('status', 'Pembayaran belum selesai. Selesaikan pembayarannya, lalu cek status lagi.'),
            default => redirect()->route('investor.offers')->with('error', "Pembayaran {$payment->status_bayar}. Kamu bisa membayar ulang dari tawaran yang sama."),
        };
    }

    private function cannotInvest(): RedirectResponse
    {
        return redirect()->route('investor.offers')->with('error', 'Tawaran ini tidak dapat diinvestasikan. Pastikan tawaran sudah diterima dan belum diinvestasikan.');
    }
}
