<?php

namespace App\Providers;

use App\Auth\IspconfigUserProvider;
use Illuminate\Support\Facades\Auth;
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
        Auth::provider('ispconfig', function ($app, array $config) {
            return new IspconfigUserProvider($app['hash'], $config['model']);
        });
    }
}
