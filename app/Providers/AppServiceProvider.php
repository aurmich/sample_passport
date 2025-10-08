<?php

declare(strict_types=1);

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Passport\Passport;

final class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    #[\Override]
    public function register(): void
    {
        // Register services here if needed
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Passport routes are automatically registered in Laravel Passport 13.2
        // No need to call Passport::routes() anymore

        // Use custom Client model with Spatie Permission support
        Passport::useClientModel(\App\Models\Client::class);
    }
}
