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
        Schema::create('product_cost_items', function (Blueprint $table): void {
            $table->id('product_cost_item_id');
            $table->foreignId('product_id')->constrained('products', 'product_id')->cascadeOnDelete();
            $table->string('jenis_biaya', 30);
            $table->string('nama_biaya');
            $table->decimal('nominal', 15, 2);
            $table->timestamps();
            $table->index(['product_id', 'jenis_biaya']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_cost_items');
    }
};
