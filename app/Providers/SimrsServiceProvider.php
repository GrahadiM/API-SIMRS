<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\SimrsApiService;
use Illuminate\Support\Facades\Http;

class SimrsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SimrsApiService::class, function ($app) {
            return new SimrsApiService(
                config('simrs.base_url'),
                config('simrs.username'),
                config('simrs.password')
            );
        });
    }

    public function boot(): void
    {
        // Konfigurasi HTTP client global
        Http::macro('simrs', function () {
            return Http::withOptions([
                'base_uri' => config('simrs.base_url'),
                'timeout' => 30,
                'connect_timeout' => 10,
                'verify' => false, // Hanya untuk development
            ]);
        });
    }
}
