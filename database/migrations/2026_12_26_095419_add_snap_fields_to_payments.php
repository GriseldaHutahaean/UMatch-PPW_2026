<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->uuid('gateway_order_id')->nullable()->unique();
            $table->string('gateway_transaction_id')->nullable()->unique();
            $table->text('snap_url')->nullable();
            $table->string('snap_token')->nullable();
        });
        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->foreignId('payment_id')->nullable()->unique()->constrained('payments', 'payment_id');
        });
    }

    public function down(): void
    {
        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('payment_id');
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropUnique(['gateway_order_id']);
            $table->dropUnique(['gateway_transaction_id']);
            $table->dropColumn(['gateway_order_id', 'gateway_transaction_id', 'snap_url', 'snap_token']);
        });
    }
};
