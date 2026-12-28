<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('umkm_profiles', function (Blueprint $table): void {
            $table->unsignedBigInteger('target_pendanaan')->nullable();
        });
        Schema::table('investment_offers', function (Blueprint $table): void {
            $table->decimal('expected_return', 8, 2)->nullable();
            $table->string('proposed_by')->nullable();
            $table->unsignedInteger('revision')->default(0);
        });
        Schema::create('investment_offer_history', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('offer_id')->constrained('investment_offers', 'offer_id')->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users', 'user_id')->restrictOnDelete();
            $table->decimal('jumlah_penawaran', 15, 2);
            $table->string('skema_investasi');
            $table->decimal('expected_return', 8, 2)->nullable();
            $table->string('status_penawaran');
            $table->timestamp('created_at');
        });

        DB::table('investment_offer_history')->insertUsing(
            ['offer_id', 'jumlah_penawaran', 'skema_investasi', 'status_penawaran', 'created_at'],
            DB::table('investment_offers')->select('offer_id', 'jumlah_penawaran', 'skema_investasi', 'status_penawaran')->selectRaw('CURRENT_TIMESTAMP')
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        throw new LogicException('Riwayat kesepakatan harus dipertahankan.');
    }
};
