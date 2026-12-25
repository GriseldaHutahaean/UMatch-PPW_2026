<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add additive columns for ADM-05 User Management, ADM-06 Category Management,
     * and ADM-07 Content Moderation without altering existing data or relations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->text('catatan_status')->nullable()->after('status_akun');
            $table->dateTime('status_updated_at')->nullable()->after('catatan_status');
            $table->foreignId('status_updated_by')->nullable()->after('status_updated_at')->constrained('users', 'user_id')->nullOnDelete();
        });

        Schema::table('product_categories', function (Blueprint $table): void {
            $table->string('jenis')->default('produk')->after('nama_kategori');
            $table->text('deskripsi')->nullable()->after('jenis');
            $table->string('ikon')->nullable()->after('deskripsi');
            $table->string('status')->default('aktif')->after('ikon');
            $table->timestamps();
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dateTime('moderated_at')->nullable()->after('status_moderasi');
            $table->foreignId('moderated_by')->nullable()->after('moderated_at')->constrained('users', 'user_id')->nullOnDelete();
            $table->text('catatan_moderasi')->nullable()->after('moderated_by');
            $table->softDeletes();
            $table->timestamps();
        });

        Schema::table('social_posts', function (Blueprint $table): void {
            $table->string('judul')->nullable()->after('umkm_profile_id');
            $table->dateTime('moderated_at')->nullable()->after('status_moderasi');
            $table->foreignId('moderated_by')->nullable()->after('moderated_at')->constrained('users', 'user_id')->nullOnDelete();
            $table->text('catatan_moderasi')->nullable()->after('moderated_by');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('social_posts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropSoftDeletes();
            $table->dropTimestamps();
            $table->dropColumn(['judul', 'moderated_at', 'catatan_moderasi']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('moderated_by');
            $table->dropSoftDeletes();
            $table->dropTimestamps();
            $table->dropColumn(['moderated_at', 'catatan_moderasi']);
        });

        Schema::table('product_categories', function (Blueprint $table): void {
            $table->dropTimestamps();
            $table->dropColumn(['jenis', 'deskripsi', 'ikon', 'status']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('status_updated_by');
            $table->dropColumn(['catatan_status', 'status_updated_at']);
        });
    }
};
