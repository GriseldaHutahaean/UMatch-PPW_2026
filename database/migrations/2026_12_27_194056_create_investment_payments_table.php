<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pembayaran investasi lewat Midtrans Snap Sandbox. Terpisah dari tabel
     * `payments` milik pesanan Customer.
     */
    public function up(): void
    {
        Schema::create('investment_payments', function (Blueprint $table) {
            $table->id('investment_payment_id');
            $table->foreignId('offer_id')->constrained('investment_offers', 'offer_id')->restrictOnDelete();
            $table->string('gateway_order_id', 50)->unique();
            $table->decimal('jumlah_bayar', 15, 2);
            $table->string('status_bayar');
            $table->string('snap_token')->nullable();
            $table->text('redirect_url')->nullable();
            $table->string('metode')->nullable();
            $table->string('gateway_transaction_id')->nullable();
            $table->dateTime('dibuat_pada');
            $table->dateTime('tanggal_bayar')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('investment_payments');
    }
};
