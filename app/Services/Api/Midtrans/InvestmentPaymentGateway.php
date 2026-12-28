<?php

namespace App\Services\Api\Midtrans;

use App\Models\InvestmentOffer;
use App\Models\InvestmentPayment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

/**
 * Midtrans Snap Sandbox untuk pembayaran investasi. Terpisah dari
 * MidtransGateway milik checkout Customer karena callback dan datanya berbeda.
 */
class InvestmentPaymentGateway
{
    public function isConfigured(): bool
    {
        return filled(config('services.midtrans.server_key')) && ! config('services.midtrans.production');
    }

    private function configure(): void
    {
        if (! $this->isConfigured()) {
            throw ValidationException::withMessages(['pembayaran' => 'Midtrans Sandbox belum dikonfigurasi.']);
        }

        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = false;
        Config::$curlOptions = [CURLOPT_HTTPHEADER => [], CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15];
        Config::$isSanitized = config('services.midtrans.sanitized');
        Config::$is3ds = config('services.midtrans.three_ds');
    }

    /**
     * Membuat transaksi Snap dan mengembalikan token serta redirect_url.
     */
    public function create(InvestmentPayment $payment, InvestmentOffer $offer): object
    {
        $this->configure();

        try {
            return Snap::createTransaction([
                'transaction_details' => ['order_id' => $payment->gateway_order_id, 'gross_amount' => (int) $payment->jumlah_bayar],
                'item_details' => [[
                    'id' => 'INVESTASI-'.$offer->getKey(),
                    'price' => (int) $payment->jumlah_bayar,
                    'quantity' => 1,
                    'name' => Str::limit('Investasi di '.$offer->umkmProfile->nama_usaha, 50, ''),
                ]],
                'callbacks' => ['finish' => route('investor.payments.finish')],
            ]);
        } catch (Throwable) {
            Log::warning('Snap Sandbox investasi tidak tersedia', ['reference' => $payment->gateway_order_id]);

            throw ValidationException::withMessages(['pembayaran' => 'Midtrans belum bisa dihubungi. Coba lagi beberapa saat lagi.']);
        }
    }

    /**
     * Status transaksi di Midtrans, atau null jika belum ada atau tidak bisa dihubungi.
     */
    public function status(string $reference): ?object
    {
        $this->configure();

        try {
            return (object) Transaction::status($reference);
        } catch (Throwable) {
            Log::info('Status Snap Sandbox investasi belum tersedia', ['reference' => $reference]);

            return null;
        }
    }
}
