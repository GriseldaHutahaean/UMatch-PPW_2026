<?php

use App\Http\Controllers\Customer\CustomerStoreController;
use App\Http\Controllers\Shared\OrderChatController;
use App\Http\Controllers\Umkm\StoreSettingsController;
use App\Http\Controllers\Umkm\UmkmDashboardController;
use App\Http\Controllers\Umkm\UmkmNotificationController;
use App\Http\Controllers\Umkm\UmkmSearchController;
use Illuminate\Support\Facades\Route;

Route::get('/umkm/dashboard', [UmkmDashboardController::class, 'dashboard'])
    ->middleware('role:umkm')
    ->name('umkm.dashboard');
Route::get('/umkm/dashboard/metrics', [UmkmDashboardController::class, 'dashboardMetrics'])
    ->middleware('role:umkm')
    ->name('umkm.dashboard.metrics');

Route::middleware('role:umkm')->prefix('umkm')->name('umkm.')->group(function (): void {
    Route::get('/search', [UmkmSearchController::class, 'index'])->name('search');
    Route::get('/notifications', [UmkmNotificationController::class, 'index'])->name('notifications');
    Route::patch('/notifications/{notification}/read', [UmkmNotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/order-chats', [OrderChatController::class, 'umkmIndex'])->name('order-chats.index');
    Route::get('/orders/{order}/chat', [OrderChatController::class, 'umkmShow'])->name('orders.chat');
    Route::post('/orders/{order}/chat', [OrderChatController::class, 'umkmStore'])->name('orders.chat.store');
    Route::get('/products', [UmkmDashboardController::class, 'products'])->name('products');
    Route::get('/products/create', [UmkmDashboardController::class, 'createProduct'])->name('products.create');
    Route::post('/products', [UmkmDashboardController::class, 'storeProduct'])->name('products.store');
    Route::get('/products/{product}/edit', [UmkmDashboardController::class, 'editProduct'])->name('products.edit');
    Route::put('/products/{product}', [UmkmDashboardController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [UmkmDashboardController::class, 'destroyProduct'])->name('products.destroy');
    Route::get('/orders', [UmkmDashboardController::class, 'orders'])->name('orders');
    Route::patch('/orders/{order}/status', [UmkmDashboardController::class, 'updateOrderStatus'])->name('orders.status');
    Route::get('/stock', [UmkmDashboardController::class, 'stock'])->name('stock');
    Route::get('/finance', [UmkmDashboardController::class, 'finance'])->name('finance');
    Route::post('/finance/transactions', [UmkmDashboardController::class, 'storeTransaction'])->name('finance.transactions.store');
    Route::get('/investors', [UmkmDashboardController::class, 'investors'])->name('investors');
    Route::patch('/investors/{offer}', [UmkmDashboardController::class, 'updateInvestmentOffer'])->name('investors.update');
    Route::get('/reports', [UmkmDashboardController::class, 'reports'])->name('reports');
    Route::get('/store', [StoreSettingsController::class, 'show'])->name('store');
    Route::put('/store/settings/{section}', [StoreSettingsController::class, 'update'])->name('store.settings');
    Route::patch('/store/funding', [StoreSettingsController::class, 'funding'])->name('store.funding');
    Route::get('/store/preview', [CustomerStoreController::class, 'preview'])->name('store.preview');
    Route::post('/store/verification/resubmit', [StoreSettingsController::class, 'resubmitVerification'])->name('store.verification.resubmit');
    Route::put('/store', [UmkmDashboardController::class, 'updateStore'])->name('store.update');
});
