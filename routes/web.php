<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerCheckoutController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\CustomerFavoriteController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerProductController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\SocialAuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('splash');
})->name('landing');

Route::view('/onboarding', 'onboarding')->name('onboarding');

Route::get('/roles', fn () => view('auth.choose-role', [
    'selectedRole' => session('selected_role'),
]))->name('roles.choose');
Route::post('/roles', [AuthController::class, 'selectRole'])->name('roles.select');
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.store');
Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
Route::post('/register', [AuthController::class, 'register'])->name('register.store');
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::get('/auth/google', [SocialAuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [SocialAuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

Route::middleware('auth')->group(function (): void {
    Route::get('/dashboard', function () {
        $selectedRole = session('selected_role');
        $role = $selectedRole && auth()->user()->hasRole($selectedRole)
            ? $selectedRole
            : auth()->user()->getPrimaryRole();

        return $role ? redirect()->route($role.'.dashboard') : redirect()->route('roles.choose');
    })->name('dashboard');

    Route::middleware('role:customer')->prefix('customer')->name('customer.')->group(function (): void {
        Route::get('/dashboard', [CustomerDashboardController::class, 'index'])->name('dashboard');
        Route::get('/products', [CustomerProductController::class, 'index'])->name('products.index');
        Route::get('/products/{product}', [CustomerProductController::class, 'show'])->name('products.show');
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
        Route::get('/profile', [CustomerProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [CustomerProfileController::class, 'update'])->name('profile.update');
    });

    foreach (['admin', 'umkm', 'investor'] as $role) {
        Route::view("/{$role}/dashboard", 'dashboard', ['role' => $role])
            ->middleware("role:{$role}")
            ->name("{$role}.dashboard");
    }
});
