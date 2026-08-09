<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach ((array) config('adana.constants', []) as $name => $value) {
            if (!defined($name)) {
                define($name, $value);
            }
        }

        date_default_timezone_set(defined('APP_TIMEZONE') ? APP_TIMEZONE : config('app.timezone'));

        foreach ([
            'database.php',
            'response.php',
            'security.php',
            'entitlements.php',
            'mail.php',
            'account-recovery.php',
            'upgrade-manager.php',
            'helpers.php',
            'payout.php',
        ] as $supportFile) {
            require_once app_path('Support/' . $supportFile);
        }
    }

    public function boot(): void
    {
        // Application boot hooks belong here when a module needs them.
    }
}
