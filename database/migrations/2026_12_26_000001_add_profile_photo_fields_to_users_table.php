<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add additive columns on users to track Google avatar URLs and
     * manual profile photo sources without overwriting custom photos.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'google_avatar')) {
                $table->string('google_avatar')->nullable()->after('foto_profil');
            }

            if (! Schema::hasColumn('users', 'foto_profil_source')) {
                $table->string('foto_profil_source', 20)->nullable()->after('google_avatar');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $columns = array_values(array_filter([
                Schema::hasColumn('users', 'google_avatar') ? 'google_avatar' : null,
                Schema::hasColumn('users', 'foto_profil_source') ? 'foto_profil_source' : null,
            ]));

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
