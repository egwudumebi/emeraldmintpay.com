<?php

namespace App\Providers;

use App\Models\User;
use App\Services\AccountDetails\AccountDetailsProvider;
use App\Services\AccountDetails\InHouseAccountDetailsProvider;
use App\Services\AccountDetails\LeadBankAccountDetailsProvider;
use App\Services\AccountDetails\SandboxAccountDetailsProvider;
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

        $this->app->bind(AccountDetailsProvider::class, function (): AccountDetailsProvider {
            return match (config('services.account_details.driver')) {
                'in_house' => new InHouseAccountDetailsProvider((array) config('services.account_details.in_house', [])),
                'lead_bank' => new LeadBankAccountDetailsProvider(
                    config('services.lead_bank.key'),
                    config('services.lead_bank.url'),
                ),
                default => new SandboxAccountDetailsProvider($this->app->isProduction()),
            };
        });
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
