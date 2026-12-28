<?php

namespace App\Services\Api\Midtrans;

use App\Models\Payment;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use Throwable;

class MidtransGateway
{
    private function configure(): void
    {
        if (! config('services.midtrans.server_key') || config('services.midtrans.production')) {
            throw ValidationException::withMessages(['pembayaran' => 'Midtrans Sandbox belum dikonfigurasi.']);
        }
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = false;
        Config::$curlOptions = [CURLOPT_HTTPHEADER => [], CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 15];
        Config::$isSanitized = config('services.midtrans.sanitized');
        Config::$is3ds = config('services.midtrans.three_ds');
    }

    public function create(Payment $payment): object
    {
        $this->configure();
        try {
            return Snap::createTransaction([
                'transaction_details' => ['order_id' => $payment->gateway_order_id, 'gross_amount' => (int) $payment->jumlah_bayar],
                'callbacks' => ['finish' => route('customer.orders.show', $payment->order_id)],
            ]);
        } catch (Throwable) {
            Log::warning('Snap Sandbox checkout unavailable', ['reference' => $payment->gateway_order_id]);
            throw ValidationException::withMessages(['pembayaran' => 'Midtrans belum bisa dihubungi. Keranjang tetap tersimpan.']);
        }
    }

    public function status(string $reference): object
    {
        $this->configure();
        try {
            return (object) Transaction::status($reference);
        } catch (Throwable) {
            Log::warning('Snap Sandbox status unavailable', ['reference' => $reference]);
            abort(503);
        }
    }
}
