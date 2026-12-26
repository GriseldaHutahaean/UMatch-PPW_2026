<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Additive, backward-compatible columns on notifications for Admin Notification Center.
     */
    public function up(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            if (! Schema::hasColumn('notifications', 'sender_role')) {
                $table->string('sender_role', 30)->nullable()->after('jenis');
            }
            if (! Schema::hasColumn('notifications', 'target_url')) {
                $table->string('target_url')->nullable()->after('isi');
            }
            if (! Schema::hasColumn('notifications', 'read_at')) {
                $table->dateTime('read_at')->nullable()->after('status_baca');
            }
            if (! Schema::hasColumn('notifications', 'dedupe_key')) {
                $table->string('dedupe_key', 120)->nullable()->after('waktu');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('notifications', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('notifications', 'sender_role') ? 'sender_role' : null,
                Schema::hasColumn('notifications', 'target_url') ? 'target_url' : null,
                Schema::hasColumn('notifications', 'read_at') ? 'read_at' : null,
                Schema::hasColumn('notifications', 'dedupe_key') ? 'dedupe_key' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
