<?php

namespace App\Providers;

use App\Models\UserNotification;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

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
        View::composer(['layouts.investor', 'investor.notifications'], function (ViewContract $view): void {
            $view->with('unreadNotificationCount', UserNotification::query()
                ->where('user_id', auth()->id())
                ->where('status_baca', false)
                ->count());
        });
    }
}
