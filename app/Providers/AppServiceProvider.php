<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        if (! function_exists('bcadd')) {
            require_once app_path('Support/bcmath_polyfill.php');
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['partials.landing.nav', 'partials.desk.sidebar', 'partials.desk.topbar'], function ($view): void {
            $user = auth()->user();
            $unreadAlerts = $user instanceof User ? $user->unreadNotifications()->count() : 0;

            $view->with('unreadAlerts', $unreadAlerts);
        });
    }
}
