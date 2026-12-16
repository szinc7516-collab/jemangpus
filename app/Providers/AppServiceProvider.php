<?php

namespace App\Providers;

use App\Models\AppNotification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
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
        $this->loadMigrationsFrom([
            database_path('migrations/framework'),
            database_path('migrations/app'),
        ]);

        Carbon::setLocale('id');

        View::composer('layouts.navigation', function ($view) {
            $unreadCount = Auth::check()
                ? AppNotification::where('user_id', Auth::id())
                    ->where('is_read', false)
                    ->count()
                : 0;

            $view->with('unreadCount', $unreadCount);
        });
    }
}
