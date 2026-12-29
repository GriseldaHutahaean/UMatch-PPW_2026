<?php

use App\Http\Controllers\Investor\InvestorDashboardController;
use App\Http\Controllers\Investor\InvestorNotificationController;
use App\Http\Controllers\Investor\InvestorOfferController;
use App\Http\Controllers\Investor\InvestorPaymentController;
use App\Http\Controllers\Investor\InvestorPortfolioController;
use App\Http\Controllers\Investor\InvestorProfileController;
use App\Http\Controllers\Investor\InvestorUmkmController;
use App\Http\Controllers\Umkm\UmkmDashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:investor')->prefix('investor')->name('investor.')->group(function (): void {
    Route::get('/dashboard', [InvestorDashboardController::class, 'index'])->name('dashboard');
    Route::get('/explore', [InvestorDashboardController::class, 'explore'])->name('explore');
    Route::get('/umkms/{umkm}', [InvestorUmkmController::class, 'show'])->name('umkms.show');
    Route::post('/umkms/{umkm}/offers', [InvestorOfferController::class, 'store'])->name('umkms.offers.store');
    Route::get('/offers', [InvestorDashboardController::class, 'offers'])->name('offers');
    Route::patch('/offers/{offer}', [InvestorOfferController::class, 'update'])->name('offers.update');
    Route::patch('/offers/{offer}/respond', [UmkmDashboardController::class, 'updateInvestmentOffer'])->name('offers.respond');
    Route::patch('/offers/{offer}/cancel', [InvestorOfferController::class, 'cancel'])->name('offers.cancel');
    Route::post('/offers/{offer}/invest', [InvestorPaymentController::class, 'store'])->name('offers.invest');
    Route::get('/payments/finish', [InvestorPaymentController::class, 'finish'])->name('payments.finish');
    Route::post('/payments/{payment}/check', [InvestorPaymentController::class, 'check'])->name('payments.check');
    Route::get('/portfolio', [InvestorPortfolioController::class, 'index'])->name('portfolio');
    Route::patch('/portfolio/{investment}/return', [InvestorPortfolioController::class, 'updateReturn'])->name('portfolio.return');
    Route::get('/help', [InvestorDashboardController::class, 'help'])->name('help');
    Route::get('/notifications', [InvestorNotificationController::class, 'index'])->name('notifications');
    Route::patch('/notifications/read-all', [InvestorNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    Route::patch('/notifications/{notification}/read', [InvestorNotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::get('/profile', [InvestorProfileController::class, 'edit'])->name('profile');
    Route::put('/profile', [InvestorProfileController::class, 'update'])->name('profile.update');
    Route::patch('/profile/investment', [InvestorProfileController::class, 'updateInvestment'])->name('profile.investment');
    Route::put('/profile/password', [InvestorProfileController::class, 'updatePassword'])->middleware('throttle:6,1')->name('profile.password');
    Route::get('/profile/photo', [InvestorProfileController::class, 'photo'])->name('profile.photo');
    Route::post('/profile/photo', [InvestorProfileController::class, 'updatePhoto'])->name('profile.photo.update');
    Route::delete('/profile/photo', [InvestorProfileController::class, 'destroyPhoto'])->name('profile.photo.destroy');
});
