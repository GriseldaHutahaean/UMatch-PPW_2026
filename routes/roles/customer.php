<?php

use App\Http\Controllers\Customer\CustomerCartController;
use App\Http\Controllers\Customer\CustomerCheckoutController;
use App\Http\Controllers\Customer\CustomerDashboardController;
use App\Http\Controllers\Customer\CustomerFavoriteController;
use App\Http\Controllers\Customer\CustomerNotificationController;
use App\Http\Controllers\Customer\CustomerOrderController;
use App\Http\Controllers\Customer\CustomerProductController;
use App\Http\Controllers\Customer\CustomerProfileController;
use App\Http\Controllers\Customer\CustomerStoreController;
use App\Http\Controllers\Shared\OrderChatController;
use Illuminate\Support\Facades\Route;

Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function (): void {
    Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/products', [CustomerProductController::class, 'index'])->name('products.index');
    Route::get('/products/{product}', [CustomerProductController::class, 'show'])->name('products.show');
    Route::get('/stores/{umkm}', [CustomerStoreController::class, 'show'])->name('stores.show');
    Route::get('/favorites', [CustomerFavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{product}/toggle', [CustomerFavoriteController::class, 'toggle'])->name('favorites.toggle');
    Route::get('/cart', [CustomerCartController::class, 'index'])->name('cart.index');
    Route::post('/cart/{product}', [CustomerCartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{product}', [CustomerCartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{product}', [CustomerCartController::class, 'destroy'])->name('cart.destroy');
    Route::get('/checkout', [CustomerCheckoutController::class, 'create'])->name('checkout.create');
    Route::post('/checkout', [CustomerCheckoutController::class, 'store'])->name('checkout.store');
    Route::get('/notifications', [CustomerNotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications/{notificationId}/read', [CustomerNotificationController::class, 'markRead'])->name('notifications.read');
    Route::get('/orders', [CustomerOrderController::class, 'index'])->name('orders.index');
    Route::get('/orders/{order}', [CustomerOrderController::class, 'show'])->name('orders.show');
    Route::get('/orders/{order}/chat', [OrderChatController::class, 'customerShow'])->name('orders.chat');
    Route::post('/orders/{order}/chat', [OrderChatController::class, 'customerStore'])->name('orders.chat.store');
    Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
});
