<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add additive verification tracking columns to existing UMKM & Investor profiles
     * and create the shared verification_logs audit trail table.
     */
    public function up(): void
    {
        Schema::table('umkm_profiles', function (Blueprint $table): void {
            $table->dateTime('submitted_at')->nullable()->after('terima_investasi');
            $table->dateTime('reviewed_at')->nullable()->after('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users', 'user_id')->nullOnDelete();
            $table->text('catatan_verifikasi')->nullable()->after('reviewed_by');
        });

        Schema::table('investor_profiles', function (Blueprint $table): void {
            $table->dateTime('submitted_at')->nullable()->after('status_verifikasi');
            $table->dateTime('reviewed_at')->nullable()->after('submitted_at');
            $table->foreignId('reviewed_by')->nullable()->after('reviewed_at')->constrained('users', 'user_id')->nullOnDelete();
            $table->text('catatan_verifikasi')->nullable()->after('reviewed_by');
        });

        Schema::create('verification_logs', function (Blueprint $table): void {
            $table->id();
            $table->string('verifiable_type');
            $table->unsignedBigInteger('verifiable_id');
            $table->foreignId('admin_id')->nullable()->constrained('users', 'user_id')->nullOnDelete();
            $table->string('admin_name');
            $table->string('action');
            $table->string('previous_status');
            $table->string('new_status');
            $table->text('reason')->nullable();
            $table->dateTime('decided_at')->index();
            $table->timestamps();

            $table->index(['verifiable_type', 'verifiable_id']);
        });

        // Backfill submitted_at for existing records from earliest uploaded document or user registration time.
        DB::table('umkm_profiles')
            ->whereNull('submitted_at')
            ->orderBy('umkm_profile_id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    $earliestDoc = DB::table('umkm_documents')
                        ->where('umkm_profile_id', $profile->umkm_profile_id)
                        ->min('tanggal_unggah');
                    $userCreated = DB::table('users')
                        ->where('user_id', $profile->user_id)
                        ->value('created_at');

                    $submittedAt = $earliestDoc ?? $userCreated;
                    if ($submittedAt !== null) {
                        DB::table('umkm_profiles')
                            ->where('umkm_profile_id', $profile->umkm_profile_id)
                            ->update(['submitted_at' => $submittedAt]);
                    }
                }
            }, 'umkm_profile_id');

        DB::table('investor_profiles')
            ->whereNull('submitted_at')
            ->orderBy('investor_profile_id')
            ->chunkById(100, function ($profiles): void {
                foreach ($profiles as $profile) {
                    $earliestDoc = DB::table('investor_documents')
                        ->where('investor_profile_id', $profile->investor_profile_id)
                        ->min('tanggal_unggah');
                    $userCreated = DB::table('users')
                        ->where('user_id', $profile->user_id)
                        ->value('created_at');

                    $submittedAt = $earliestDoc ?? $userCreated;
                    if ($submittedAt !== null) {
                        DB::table('investor_profiles')
                            ->where('investor_profile_id', $profile->investor_profile_id)
                            ->update(['submitted_at' => $submittedAt]);
                    }
                }
            }, 'investor_profile_id');
    }

    public function down(): void
    {
        Schema::dropIfExists('verification_logs');

        Schema::table('investor_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['submitted_at', 'reviewed_at', 'catatan_verifikasi']);
        });

        Schema::table('umkm_profiles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('reviewed_by');
            $table->dropColumn(['submitted_at', 'reviewed_at', 'catatan_verifikasi']);
        });
    }
};
