<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Percakapan antara satu investor dan satu UMKM.
     */
    public function up(): void
    {
        if (Schema::hasTable('conversations')) {
            return;
        }

        Schema::create('conversations', function (Blueprint $table): void {
            $table->id('conversation_id');
            $table->foreignId('investor_profile_id')->constrained('investor_profiles', 'investor_profile_id')->restrictOnDelete();
            $table->foreignId('umkm_profile_id')->constrained('umkm_profiles', 'umkm_profile_id')->restrictOnDelete();
            $table->unique(['investor_profile_id', 'umkm_profile_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // The canonical conversations table is owned by the earlier migration.
    }
};
