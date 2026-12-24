<?php

namespace App\Providers;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    private static bool $dbChecked = false;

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
        if ($this->app->isProduction()) {
            URL::forceScheme('https');

            if (! self::$dbChecked && ! $this->app->runningInConsole()) {
                self::$dbChecked = true;
                try {
                    if (! Schema::hasTable('users')) {
                        Artisan::call('migrate', ['--force' => true]);
                        Artisan::call('db:seed', ['--force' => true]);
                    } elseif (! Schema::hasTable('media_files')) {
                        Artisan::call('migrate', ['--force' => true]);
                    }
                } catch (\Throwable) {
                    // Ignorar si la base de datos aún no responde durante el arranque
                }
            }
        }
    }
}
