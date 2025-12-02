<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Services\Simrs\SimrsApiService;
use App\Services\Simrs\TeramedikApiService;


class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Binding interface ke implementation
        $this->app->bind(SimrsApiService::class, TeramedikApiService::class);

        // Atau singleton jika ingin instance yang sama
        // $this->app->singleton(SimrsApiService::class, function ($app) {
        //     return new TeramedikApiService();
        // });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Pre-cache data jika diperlukan
        if ($this->app->environment('production')) {
            // Cache data yang sering diakses
        }
    }
}
