<?php

namespace App\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\View\View as ViewInstance;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer('layouts.customer', function (ViewInstance $view): void {
            $user = auth()->user();
            $profile = $user?->customerProfile;

            $view->with('cartCount', $profile?->cart?->items()->sum('jumlah') ?? 0);
            $view->with('unreadNotifications', $user?->customerNotifications()->where('status_baca', false)->count() ?? 0);
        });
    }
}
