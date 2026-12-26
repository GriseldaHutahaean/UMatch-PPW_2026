<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('umkm_profiles', function (Blueprint $table): void {
            $table->json('store_settings')->nullable();
            $table->text('bank_details')->nullable();
        });
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('fulfillment_method')->nullable();
            $table->unsignedBigInteger('shipping_fee')->default(0);
        });
        foreach (['pemasukan' => ['Penjualan', 'Pemasukan lainnya'], 'pengeluaran' => ['Bahan baku', 'Operasional', 'Pengeluaran lainnya']] as $type => $names) {
            foreach ($names as $name) {
                DB::table('financial_categories')->updateOrInsert(['jenis' => $type, 'nama_kategori' => $name]);
            }
        }
        $category = DB::table('financial_categories')->where(['jenis' => 'pemasukan', 'nama_kategori' => 'Penjualan'])->value('fin_category_id');
        DB::table('payments')->join('orders', 'orders.order_id', '=', 'payments.order_id')
            ->where('status_bayar', 'berhasil')->where('status_pesanan', 'selesai')->whereNotNull('tanggal_bayar')
            ->select('payments.*', 'orders.umkm_profile_id')->chunkById(200, function ($rows) use ($category): void {
                foreach ($rows as $row) {
                    if (! DB::table('financial_transactions')->where('payment_id', $row->payment_id)->exists()) {
                        DB::table('financial_transactions')->insert(['payment_id' => $row->payment_id, 'umkm_profile_id' => $row->umkm_profile_id, 'fin_category_id' => $category, 'jenis' => 'pemasukan', 'nominal' => $row->jumlah_bayar, 'tanggal' => substr($row->tanggal_bayar, 0, 10), 'deskripsi' => 'Penjualan pesanan #'.$row->order_id]);
                    }
                }
            }, 'payments.payment_id', 'payment_id');
    }

    public function down(): void
    {
        Schema::table('umkm_profiles', fn (Blueprint $table) => $table->dropColumn(['store_settings', 'bank_details']));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['fulfillment_method', 'shipping_fee']));
    }
};
