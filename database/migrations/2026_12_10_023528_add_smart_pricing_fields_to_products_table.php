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
            $table->decimal('berat_bersih', 15, 4)->nullable()->after('satuan');
            $table->string('satuan_berat', 10)->nullable()->after('berat_bersih');
            $table->string('strategi_harga', 20)->nullable()->after('metode_harga');
            $table->string('basis_target_margin', 10)->nullable()->after('strategi_harga');
            $table->decimal('target_markup', 8, 2)->default(30)->after('target_margin');
            $table->decimal('target_harga_jual', 15, 2)->nullable()->after('target_markup');
            $table->decimal('harga_pasar_referensi', 15, 2)->nullable()->after('target_harga_jual');
            $table->decimal('total_biaya_produksi', 15, 2)->nullable()->after('harga_pasar_referensi');
            $table->decimal('harga_impas', 15, 2)->nullable()->after('total_biaya_produksi');
            $table->decimal('harga_rekomendasi', 15, 2)->nullable()->after('harga_impas');
            $table->decimal('markup_persen', 8, 2)->nullable()->after('harga_rekomendasi');
            $table->decimal('profit_margin_persen', 8, 2)->nullable()->after('markup_persen');
            $table->decimal('estimasi_omzet', 15, 2)->nullable()->after('profit_margin_persen');
            $table->decimal('estimasi_laba', 15, 2)->nullable()->after('estimasi_omzet');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn([
                'berat_bersih',
                'satuan_berat',
                'strategi_harga',
                'basis_target_margin',
                'target_markup',
                'target_harga_jual',
                'harga_pasar_referensi',
                'total_biaya_produksi',
                'harga_impas',
                'harga_rekomendasi',
                'markup_persen',
                'profit_margin_persen',
                'estimasi_omzet',
                'estimasi_laba',
            ]);
        });
    }
};
