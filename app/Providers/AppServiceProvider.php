<?php

namespace App\Providers;

use App\Models\ConversationMessage;
use App\Models\UmkmProfile;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('manage-store', fn (User $user, UmkmProfile $shop): bool => $user->hasRole('umkm') && (int) $shop->user_id === (int) $user->getKey());
        View::composer('layouts.customer', function (ViewInstance $view): void {
            $user = auth()->user();
            $profile = $user?->customerProfile;
            $data = $view->getData();

            if (! array_key_exists('cartCount', $data)) {
                $view->with('cartCount', $profile?->cart?->items()->sum('jumlah') ?? 0);
            }

            if (! array_key_exists('unreadNotifications', $data)) {
                $view->with('unreadNotifications', $user?->customerNotifications()->where('status_baca', false)->count() ?? 0);
            }
        });

        View::composer(['layouts.investor', 'investor.notifications'], function (ViewContract $view): void {
            $data = $view->getData();

            if (! array_key_exists('unreadNotificationCount', $data)) {
                $view->with('unreadNotificationCount', UserNotification::query()
                    ->where('user_id', auth()->id())
                    ->where('status_baca', false)
                    ->count());
            }

            if (! array_key_exists('unreadMessageCount', $data)) {
                $view->with('unreadMessageCount', ConversationMessage::query()
                    ->whereNull('read_at')
                    ->where('sender_id', '<>', auth()->id())
                    ->whereHas('conversation', fn ($query) => $query->where(function ($query): void {
                        $query->where(fn ($query) => $query->where('participant_one_id', auth()->id())->where('participant_one_role', 'investor'))
                            ->orWhere(fn ($query) => $query->where('participant_two_id', auth()->id())->where('participant_two_role', 'investor'));
                    }))
                    ->count());
            }
        });
    }
}
