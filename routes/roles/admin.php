<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminProfilePhotoController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\CategoryManagementController;
use App\Http\Controllers\Admin\ContentModerationController;
use App\Http\Controllers\Admin\PlatformReportController;
use App\Http\Controllers\Admin\PromotionManagementController;
use App\Http\Controllers\Admin\TransactionMonitoringController;
use App\Http\Controllers\Admin\UmkmVerificationController;
use App\Http\Controllers\Admin\UserManagementController;
use Illuminate\Support\Facades\Route;

// Admin guest routes (redirect to dashboard if already authenticated as admin)
Route::prefix('admin')->name('admin.')->middleware('admin.guest')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'login'])->name('login.store');
});

// Admin protected routes
Route::prefix('admin')->name('admin.')->middleware('admin.auth')->group(function (): void {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/metrics', [AdminDashboardController::class, 'metrics'])->name('dashboard.metrics');

    // Pengelolaan Foto Profil Admin
    Route::post('/profile/photo', [AdminProfilePhotoController::class, 'update'])->name('profile.photo.update');
    Route::get('/profile/photo/{user}', [AdminProfilePhotoController::class, 'show'])->name('profile.photo.show');
    Route::get('/profile/google/connect', [AdminProfilePhotoController::class, 'connectGoogle'])->name('profile.google.connect');

    // Notification Center Admin
    Route::get('/notifications', [AdminNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/read-all', [AdminNotificationController::class, 'markAllRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [AdminNotificationController::class, 'markRead'])->name('notifications.read');

    // Verifikasi Bisnis UMKM (ADM-03)
    Route::get('/umkm-verification', [UmkmVerificationController::class, 'index'])->name('umkm-verification');
    Route::get('/umkm-verification/documents/{document}', [UmkmVerificationController::class, 'document'])->name('umkm-verification.document');
    Route::get('/umkm-verification/{umkmProfile}', [UmkmVerificationController::class, 'show'])->name('umkm-verification.show');
    Route::post('/umkm-verification/{umkmProfile}/decide', [UmkmVerificationController::class, 'decide'])->name('umkm-verification.decide');

    // Manajemen Pengguna (ADM-05)
    Route::get('/users', [UserManagementController::class, 'index'])->name('users');
    Route::get('/users/{user}', [UserManagementController::class, 'show'])->name('users.show');
    Route::post('/users/{user}/status', [UserManagementController::class, 'updateStatus'])->name('users.status');

    // Manajemen Kategori (ADM-06)
    Route::get('/categories', [CategoryManagementController::class, 'index'])->name('categories');
    Route::post('/categories', [CategoryManagementController::class, 'store'])->name('categories.store');
    Route::put('/categories/{category}', [CategoryManagementController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryManagementController::class, 'destroy'])->name('categories.destroy');

    // Moderasi Konten (ADM-07)
    Route::get('/content-moderation', [ContentModerationController::class, 'index'])->name('content-moderation');
    Route::get('/content-moderation/{type}/{id}', [ContentModerationController::class, 'show'])->name('content-moderation.show');
    Route::post('/content-moderation/{type}/{id}/decide', [ContentModerationController::class, 'decide'])->name('content-moderation.decide');

    // Transaksi & Investasi (ADM-08 — Read-Only + Activity Flagging)
    Route::get('/transactions', [TransactionMonitoringController::class, 'index'])->name('transactions');
    Route::get('/transactions/{type}/{id}', [TransactionMonitoringController::class, 'show'])->name('transactions.show');
    Route::post('/transactions/{type}/{id}/flag', [TransactionMonitoringController::class, 'toggleFlag'])->name('transactions.flag');

    // Promosi & Flash Sale (ADM-09)
    Route::get('/promotions', [PromotionManagementController::class, 'index'])->name('promotions');
    Route::post('/promotions', [PromotionManagementController::class, 'store'])->name('promotions.store');
    Route::put('/promotions/{promotion}', [PromotionManagementController::class, 'update'])->name('promotions.update');
    Route::patch('/promotions/{promotion}/toggle', [PromotionManagementController::class, 'toggle'])->name('promotions.toggle');

    // Pengumuman (ADM-10)
    Route::get('/announcements', [AnnouncementController::class, 'index'])->name('announcements');
    Route::post('/announcements', [AnnouncementController::class, 'store'])->name('announcements.store');

    // Laporan Platform (ADM-11)
    Route::get('/reports', [PlatformReportController::class, 'index'])->name('reports');
    Route::get('/reports/export', [PlatformReportController::class, 'export'])->name('reports.export');
});
