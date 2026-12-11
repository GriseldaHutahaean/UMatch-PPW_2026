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
        Schema::table('product_cost_items', function (Blueprint $table): void {
            $table->decimal('quantity', 15, 4)->nullable()->after('nama_biaya');
            $table->string('unit', 20)->nullable()->after('quantity');
            $table->decimal('unit_price', 15, 2)->nullable()->after('unit');
            $table->string('cost_basis', 10)->default('batch')->after('unit_price');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('product_cost_items', function (Blueprint $table): void {
            $table->dropColumn(['quantity', 'unit', 'unit_price', 'cost_basis']);
        });
    }
};
