<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add indexes used by dashboard aggregates, notification badges, and role navigation.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $table->index(['user_id', 'status_baca', 'waktu'], 'notifications_user_read_time_index');
        });

        Schema::table('user_roles', function (Blueprint $table): void {
            $table->index(['role_id', 'user_id'], 'user_roles_role_user_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->index(['umkm_profile_id', 'status_pesanan'], 'orders_umkm_status_index');
            $table->index(['customer_profile_id', 'tanggal_pesanan'], 'orders_customer_date_index');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['status_bayar', 'tanggal_bayar', 'order_id'], 'payments_status_date_order_index');
        });

        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->index(['umkm_profile_id', 'tanggal', 'jenis'], 'financial_umkm_date_type_index');
        });

        Schema::table('investment_offers', function (Blueprint $table): void {
            $table->index(['investor_profile_id', 'tanggal_pengajuan'], 'offers_investor_date_index');
            $table->index(['umkm_profile_id', 'tanggal_pengajuan'], 'offers_umkm_date_index');
        });
    }

    /**
     * Remove dashboard-specific indexes.
     */
    public function down(): void
    {
        Schema::table('investment_offers', function (Blueprint $table): void {
            $table->dropIndex('offers_investor_date_index');
            $table->dropIndex('offers_umkm_date_index');
        });

        Schema::table('financial_transactions', function (Blueprint $table): void {
            $table->dropIndex('financial_umkm_date_type_index');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_status_date_order_index');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropIndex('orders_umkm_status_index');
            $table->dropIndex('orders_customer_date_index');
        });

        Schema::table('user_roles', function (Blueprint $table): void {
            $table->dropIndex('user_roles_role_user_index');
        });

        Schema::table('notifications', function (Blueprint $table): void {
            $table->dropIndex('notifications_user_read_time_index');
        });
    }
};
