<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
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
        if (
            app()->isProduction()
            || str_contains(request()->getHost(), 'trycloudflare.com')
            || request()->header('X-Forwarded-Proto') === 'https'
        ) {
            URL::forceScheme('https');
        }

        // View Composer Global untuk Notifikasi & Chat (1 Query per request)
        View::composer('*', function ($view) {
            if (Auth::check()) {
                $cached = request()->attributes->get('__user_notifications_cache');
                if ($cached === null) {
                    /** @var \App\Models\User $user */
                    $user = Auth::user();

                    $buyerUnreadChat = \App\Models\Message::whereHas('conversation', fn ($q) => $q->where('buyer_id', $user->id))
                        ->where('sender_id', '!=', $user->id)
                        ->whereNull('read_at')
                        ->count();

                    $sellerUnreadChat = 0;
                    if ($user->store) {
                        $sellerUnreadChat = \App\Models\Message::whereHas('conversation', fn ($q) => $q->where('store_id', $user->store->id))
                            ->where('sender_id', '!=', $user->id)
                            ->whereNull('read_at')
                            ->count();
                    }

                    $cached = [
                        'unreadNotificationsCount' => $user->unreadNotifications()->count(),
                        'latestNotifications' => $user->notifications()->take(5)->get(),
                        'buyerUnreadChatCount' => $buyerUnreadChat,
                        'sellerUnreadChatCount' => $sellerUnreadChat,
                        'totalUnreadChatCount' => $buyerUnreadChat + $sellerUnreadChat,
                    ];
                    request()->attributes->set('__user_notifications_cache', $cached);
                }
                $view->with($cached);
            } else {
                $view->with([
                    'unreadNotificationsCount' => 0,
                    'latestNotifications' => collect(),
                    'buyerUnreadChatCount' => 0,
                    'sellerUnreadChatCount' => 0,
                    'totalUnreadChatCount' => 0,
                ]);
            }
        });
    }
}
