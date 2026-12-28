<?php

namespace App\Services\Investor;

use App\Models\Investment;
use App\Models\InvestmentOffer;
use App\Models\InvestmentPayment;
use App\Models\UserNotification;
use App\Services\Api\Midtrans\InvestmentPaymentGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alur pembayaran investasi: memulai pembayaran, menyinkronkan status dari
 * Midtrans, dan mencatat investasi setelah pembayaran berhasil.
 */
class InvestmentPaymentService
{
    public function __construct(private InvestmentPaymentGateway $gateway) {}

    /**
     * 'midtrans' jika kunci Sandbox tersedia, 'simulasi' hanya untuk lingkungan
     * lokal dan pengujian tanpa kunci, selain itu 'tidak-tersedia'.
     */
    public function mode(): string
    {
        if ($this->gateway->isConfigured()) {
            return 'midtrans';
        }

        return app()->environment(['local', 'testing']) ? 'simulasi' : 'tidak-tersedia';
    }

    /**
     * Memulai pembayaran Midtrans untuk tawaran yang diterima. Pembayaran
     * pending yang masih berlaku dipakai ulang agar tidak ada tagihan ganda.
     *
     * @throws ValidationException jika Midtrans belum dikonfigurasi atau tidak bisa dihubungi
     */
    public function start(InvestmentOffer $offer): InvestmentPayment
    {
        return DB::transaction(function () use ($offer): InvestmentPayment {
            InvestmentOffer::query()->whereKey($offer->getKey())->lockForUpdate()->firstOrFail();

            $existing = InvestmentPayment::query()
                ->where('offer_id', $offer->getKey())
                ->where('status_bayar', 'pending')
                ->whereNotNull('redirect_url')
                ->latest('investment_payment_id')
                ->first();

            if ($existing) {
                return $existing;
            }

            $payment = InvestmentPayment::query()->create([
                'offer_id' => $offer->getKey(),
                'gateway_order_id' => 'INV-'.$offer->getKey().'-'.Str::upper(Str::random(10)),
                'jumlah_bayar' => $offer->jumlah_penawaran,
                'status_bayar' => 'pending',
                'dibuat_pada' => now(),
            ]);

            $snap = $this->gateway->create($payment, $offer);

            $payment->update(['snap_token' => $snap->token ?? null, 'redirect_url' => $snap->redirect_url ?? null]);

            return $payment;
        });
    }

    /**
     * Menyamakan status pembayaran pending dengan Midtrans. Pembayaran yang
     * sudah final tidak diubah lagi, sehingga aman dipanggil berulang.
     */
    public function sync(InvestmentPayment $payment): InvestmentPayment
    {
        if (! $payment->isPending()) {
            return $payment;
        }

        $verified = $this->gateway->status($payment->gateway_order_id);

        if ($verified === null || ! $this->matches($payment, $verified)) {
            return $payment;
        }

        $status = match ($verified->transaction_status ?? null) {
            'settlement' => 'berhasil',
            'capture' => ($verified->fraud_status ?? null) === 'accept' ? 'berhasil' : 'pending',
            'deny', 'failure' => 'gagal',
            'expire' => 'kedaluwarsa',
            'cancel' => 'dibatalkan',
            default => 'pending',
        };

        if ($status === 'pending') {
            return $payment;
        }

        DB::transaction(function () use ($payment, $verified, $status): void {
            $locked = InvestmentPayment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if (! $locked->isPending()) {
                return;
            }

            $locked->update([
                'status_bayar' => $status,
                'metode' => $verified->payment_type ?? null,
                'gateway_transaction_id' => $verified->transaction_id ?? null,
                'tanggal_bayar' => $status === 'berhasil' ? now() : null,
            ]);

            if ($status === 'berhasil') {
                $this->recordInvestment($locked->offer()->with('investorProfile', 'umkmProfile')->firstOrFail());
            }
        });

        return $payment->refresh();
    }

    /**
     * Mencatat investasi aktif dari tawaran yang diterima dan memberi tahu
     * investor. Mengembalikan false jika tawaran tidak lagi bisa diinvestasikan.
     */
    public function recordInvestment(InvestmentOffer $offer): bool
    {
        $offer->loadMissing('investorProfile', 'umkmProfile');

        return DB::transaction(function () use ($offer): bool {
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
    }

    /**
     * Respons Midtrans hanya dipercaya jika order dan nominalnya sama dengan tagihan kita.
     */
    private function matches(InvestmentPayment $payment, object $verified): bool
    {
        return ($verified->order_id ?? null) === $payment->gateway_order_id
            && ($verified->gross_amount ?? null) === number_format((float) $payment->jumlah_bayar, 2, '.', '')
            && ($verified->currency ?? 'IDR') === 'IDR';
    }
}
