<?php

use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\SocialAuthController;
use App\Http\Controllers\Shared\DirectChatController;
use App\Http\Controllers\Shared\PublicHelpController;
use Illuminate\Support\Facades\Route;

require __DIR__.'/roles/admin.php';

Route::get('/', function () {
    return view('splash');
})->name('landing');

Route::view('/onboarding', 'onboarding')->name('onboarding');

Route::get('/bantuan', PublicHelpController::class)->name('help.public');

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

    require __DIR__.'/roles/customer.php';
    require __DIR__.'/roles/investor.php';
    require __DIR__.'/roles/umkm.php';
});

require __DIR__.'/api.php';
