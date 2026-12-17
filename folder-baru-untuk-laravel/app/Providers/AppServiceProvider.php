<?php

namespace App\Providers;

use Illuminate\Support\Facades\URL;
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
            app()->environment('production') ||
            str_contains(request()->getHost(), 'railway.app') ||
            str_contains(request()->getHost(), 'trycloudflare.com') ||
            str_contains(request()->getHost(), 'kamuscirebon.me')
        ) {
            URL::forceScheme('https');
        }
    }
}