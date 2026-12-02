<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->string('satuan', 30)->default('pcs')->after('jumlah_stok');
            $table->string('metode_harga', 20)->default('manual')->after('satuan');
            $table->unsignedInteger('jumlah_produksi')->default(1)->after('metode_harga');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['satuan', 'metode_harga', 'jumlah_produksi']);
        });
    }
};
