<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register()
    {
    }

    public function boot()
    {
        if (config('database.default') === 'sqlite') {
            $sqlitePath = config('database.connections.sqlite.database');
            if (is_string($sqlitePath) && $sqlitePath !== '' && $sqlitePath !== ':memory:' && !file_exists($sqlitePath)) {
                $dir = dirname($sqlitePath);
                if (!is_dir($dir)) {
                    @mkdir($dir, 0775, true);
                }
                @touch($sqlitePath);
            }
        }

        if (
            $this->app->environment('production')
            || request()->header('X-Forwarded-Proto') === 'https'
            || (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
        ) {
            URL::forceScheme('https');
        }
    }
}
