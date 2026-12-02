<?php

namespace App\Providers;

use App\Models\Message;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View as ViewContract;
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

        View::composer(['layouts.investor', 'investor.notifications'], function (ViewContract $view): void {
            $view->with('unreadNotificationCount', UserNotification::query()
                ->where('user_id', auth()->id())
                ->where('status_baca', false)
                ->count());
            $view->with('unreadMessageCount', Message::query()
                ->whereNull('dibaca_pada')
                ->where('sender_user_id', '!=', auth()->id())
                ->whereHas('conversation.investorProfile', fn ($query) => $query->where('user_id', auth()->id()))
                ->count());
        });
    }
}
