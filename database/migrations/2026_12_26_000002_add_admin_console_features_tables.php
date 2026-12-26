<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive, non-destructive schema updates for ADM-08, ADM-09, and ADM-10.
     */
    public function up(): void
    {
        Schema::table('promotions', function (Blueprint $table): void {
            if (! Schema::hasColumn('promotions', 'jenis')) {
                $table->string('jenis', 30)->default('flash_sale')->after('judul');
            }
            if (! Schema::hasColumn('promotions', 'target_pengguna')) {
                $table->string('target_pengguna', 30)->default('customer')->after('diskon');
            }
            if (! Schema::hasColumn('promotions', 'status')) {
                $table->string('status', 20)->default('aktif')->after('tanggal_selesai');
            }
            if (! Schema::hasColumn('promotions', 'created_at')) {
                $table->timestamps();
            }
        });

        if (! Schema::hasTable('admin_announcements')) {
            Schema::create('admin_announcements', function (Blueprint $table): void {
                $table->id('announcement_id');
                $table->string('judul');
                $table->text('isi');
                $table->string('target_role', 30);
                $table->unsignedInteger('recipient_count')->default(0);
                $table->string('status', 20)->default('terkirim');
                $table->foreignId('sent_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
                $table->dateTime('sent_at');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('admin_transaction_flags')) {
            Schema::create('admin_transaction_flags', function (Blueprint $table): void {
                $table->id('flag_id');
                $table->string('transaction_type', 20);
                $table->unsignedBigInteger('transaction_id');
                $table->string('reason')->nullable();
                $table->foreignId('flagged_by')->nullable()->constrained('users', 'user_id')->nullOnDelete();
                $table->dateTime('flagged_at');
                $table->timestamps();

                $table->unique(['transaction_type', 'transaction_id'], 'adm_tx_flags_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('admin_transaction_flags');
        Schema::dropIfExists('admin_announcements');

        Schema::table('promotions', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('promotions', 'jenis') ? 'jenis' : null,
                Schema::hasColumn('promotions', 'target_pengguna') ? 'target_pengguna' : null,
                Schema::hasColumn('promotions', 'status') ? 'status' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }

            if (Schema::hasColumn('promotions', 'created_at')) {
                $table->dropTimestamps();
            }
        });
    }
};
