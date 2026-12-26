<?php

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminNotificationController;
use App\Http\Controllers\Admin\AdminProfilePhotoController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\CategoryManagementController;
use App\Http\Controllers\Admin\ContentModerationController;
use App\Http\Controllers\Admin\InvestorKycController as AdminInvestorKycController;
use App\Http\Controllers\Admin\PlatformReportController;
use App\Http\Controllers\Admin\PromotionManagementController;
use App\Http\Controllers\Admin\TransactionMonitoringController;
use App\Http\Controllers\Admin\UmkmVerificationController;
use App\Http\Controllers\Admin\UserManagementController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerCartController;
use App\Http\Controllers\CustomerCheckoutController;
use App\Http\Controllers\CustomerDashboardController;
use App\Http\Controllers\CustomerFavoriteController;
use App\Http\Controllers\CustomerNotificationController;
use App\Http\Controllers\CustomerOrderController;
use App\Http\Controllers\CustomerProductController;
use App\Http\Controllers\CustomerProfileController;
use App\Http\Controllers\CustomerStoreController;
use App\Http\Controllers\DirectChatController;
use App\Http\Controllers\InvestorDashboardController;
use App\Http\Controllers\InvestorKycController;
use App\Http\Controllers\InvestorNotificationController;
use App\Http\Controllers\InvestorOfferController;
use App\Http\Controllers\InvestorPortfolioController;
use App\Http\Controllers\InvestorProfileController;
use App\Http\Controllers\InvestorUmkmController;
use App\Http\Controllers\MidtransController;
use App\Http\Controllers\OrderChatController;
use App\Http\Controllers\SocialAuthController;
use App\Http\Controllers\StoreSettingsController;
use App\Http\Controllers\UmkmDashboardController;
use App\Http\Controllers\UmkmNotificationController;
use App\Http\Controllers\UmkmSearchController;
use Illuminate\Support\Facades\Route;

// ─────────────────────────────────────────────────────────────────────────────
// Admin-only routes — completely separate from public authentication
// ─────────────────────────────────────────────────────────────────────────────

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

    // Verifikasi KYC Investor (ADM-04)
    Route::get('/investor-kyc', [AdminInvestorKycController::class, 'index'])->name('investor-kyc');
    Route::get('/investor-kyc/documents/{document}', [AdminInvestorKycController::class, 'document'])->name('investor-kyc.document');
    Route::get('/investor-kyc/{investorProfile}', [AdminInvestorKycController::class, 'show'])->name('investor-kyc.show');
    Route::post('/investor-kyc/{investorProfile}/decide', [AdminInvestorKycController::class, 'decide'])->name('investor-kyc.decide');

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

// ─────────────────────────────────────────────────────────────────────────────
// Public routes — Customer, UMKM, and Investor (unchanged)
// ─────────────────────────────────────────────────────────────────────────────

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

    Route::middleware('role:customer,umkm,investor')->group(function (): void {
        Route::get('/chat', [DirectChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/new', [DirectChatController::class, 'create'])->name('chat.create');
        Route::get('/chat/with/{user}', [DirectChatController::class, 'start'])->name('chat.start');
        Route::get('/chat/{conversation}/messages', [DirectChatController::class, 'messages'])->name('chat.messages');
        Route::get('/chat/{conversation}', [DirectChatController::class, 'show'])->name('chat.show');
        Route::post('/chat/{conversation}', [DirectChatController::class, 'store'])->middleware('throttle:30,1')->name('chat.store');
    });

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

    // Public role dashboards (admin excluded — admin uses its own /admin/dashboard)
    Route::get('/umkm/dashboard', [UmkmDashboardController::class, 'dashboard'])
        ->middleware('role:umkm')
        ->name('umkm.dashboard');
    Route::get('/umkm/dashboard/metrics', [UmkmDashboardController::class, 'dashboardMetrics'])
        ->middleware('role:umkm')
        ->name('umkm.dashboard.metrics');

    Route::middleware('role:investor')->prefix('investor')->name('investor.')->group(function (): void {
        Route::get('/dashboard', [InvestorDashboardController::class, 'index'])->name('dashboard');
        Route::get('/explore', [InvestorDashboardController::class, 'explore'])->name('explore');
        Route::get('/umkms/{umkm}', [InvestorUmkmController::class, 'show'])->name('umkms.show');
        Route::post('/umkms/{umkm}/offers', [InvestorOfferController::class, 'store'])->name('umkms.offers.store');
        Route::get('/offers', [InvestorDashboardController::class, 'offers'])->name('offers');
        Route::post('/offers/{offer}/invest', [InvestorPortfolioController::class, 'store'])->name('offers.invest');
        Route::get('/portfolio', [InvestorPortfolioController::class, 'index'])->name('portfolio');
        Route::get('/help', [InvestorDashboardController::class, 'help'])->name('help');
        Route::get('/notifications', [InvestorNotificationController::class, 'index'])->name('notifications');
        Route::patch('/notifications/read-all', [InvestorNotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
        Route::patch('/notifications/{notification}/read', [InvestorNotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::get('/kyc', [InvestorKycController::class, 'show'])->name('kyc');
        Route::post('/kyc', [InvestorKycController::class, 'store'])->name('kyc.store');
        Route::get('/profile', [InvestorProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [InvestorProfileController::class, 'update'])->name('profile.update');
    });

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
        Route::get('/store/preview', [CustomerStoreController::class, 'preview'])->name('store.preview');
        Route::get('/store/documents/{document}', [StoreSettingsController::class, 'document'])->name('store.document');
        Route::put('/store', [UmkmDashboardController::class, 'updateStore'])->name('store.update');
    });
});

Route::post('/payments/midtrans/notification', MidtransController::class)->name('midtrans.notification');
