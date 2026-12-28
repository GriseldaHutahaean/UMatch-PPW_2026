<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Api\Midtrans\MidtransGateway;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class MidtransController extends Controller
{
    public function __invoke(Request $request, MidtransGateway $gateway): Response
    {
        $data = $request->validate([
            'order_id' => ['required', 'string', 'max:50'],
            'status_code' => ['required', 'string', 'size:3'],
            'gross_amount' => ['required', 'string', 'regex:/^\d{1,13}\.00$/D'],
            'signature_key' => ['required', 'string', 'size:128'],
        ]);
        $key = config('services.midtrans.server_key');
        abort_unless($key && hash_equals(hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$key), $data['signature_key']), 403);
        $payment = Payment::where('gateway_order_id', $data['order_id'])->firstOrFail();
        abort_unless((int) $payment->jumlah_bayar === (int) $data['gross_amount'], 422);
        $verified = $gateway->status($data['order_id']);
        abort_unless(($verified->order_id ?? null) === $data['order_id'] && ($verified->gross_amount ?? null) === $data['gross_amount'] && ($verified->currency ?? 'IDR') === 'IDR', 422);
        $status = match ($verified->transaction_status ?? null) {
            'settlement' => 'berhasil',
            'capture' => ($verified->fraud_status ?? null) === 'accept' ? 'berhasil' : 'pending',
            'deny','failure' => 'gagal',
            'expire' => 'kedaluwarsa',
            'cancel' => 'dibatalkan',
            'pending','authorize' => 'pending',
            default => null,
        };
        if ($status === null || $status === 'pending') {
            return response()->noContent();
        }
        DB::transaction(function () use ($payment, $verified, $status): void {
            $payment = Payment::whereKey($payment->getKey())->lockForUpdate()->firstOrFail();
            if ($payment->status_bayar !== 'pending') {
                return;
            }
            $order = $payment->order()->lockForUpdate()->firstOrFail();
            $paid = $status === 'berhasil';
            $payment->status_bayar = $status;
            $payment->metode = $verified->payment_type;
            $payment->gateway_transaction_id = $verified->transaction_id;
            $payment->tanggal_bayar = $paid ? now() : null;
            $payment->save();
            $order->status_pesanan = $paid ? 'baru' : 'dibatalkan';
            $order->save();
            $recipients = [$order->customerProfile->user_id];
            if ($paid) {
                $category = DB::table('financial_categories')->where(['nama_kategori' => 'Penjualan Midtrans Sandbox', 'jenis' => 'pemasukan'])->value('fin_category_id');
                if (! $category) {
                    $category = DB::table('financial_categories')->insertGetId(['nama_kategori' => 'Penjualan Midtrans Sandbox', 'jenis' => 'pemasukan']);
                }
                DB::table('financial_transactions')->insert([
                    'payment_id' => $payment->getKey(), 'umkm_profile_id' => $order->umkm_profile_id,
                    'fin_category_id' => $category, 'jenis' => 'pemasukan', 'nominal' => $payment->jumlah_bayar,
                    'tanggal' => today(), 'deskripsi' => 'Penjualan Sandbox #'.$order->getKey().' · '.$payment->metode.' · '.$payment->gateway_transaction_id.' (simulasi, bukan pencairan)',
                ]);
                $recipients[] = $order->umkmProfile->user_id;
            } else {
                foreach ($order->items()->orderBy('product_id')->get() as $item) {
                    DB::table('products')->where('product_id', $item->product_id)->increment('jumlah_stok', $item->jumlah);
                }
            }
            foreach (array_unique($recipients) as $userId) {
                DB::table('notifications')->insert(['user_id' => $userId, 'jenis' => 'pembayaran', 'judul' => 'Pembayaran '.$status, 'isi' => 'Pesanan #'.$order->getKey().': pembayaran '.$status.'.', 'status_baca' => false, 'waktu' => now()]);
            }
        }, 3);

        return response()->noContent();
    }
}
