<?php

declare(strict_types=1);

use App\Models\Client;
use App\Providers\AppServiceProvider;
use Laravel\Passport\Passport;

test('it registers application services', function () {
    $provider = new AppServiceProvider($this->app);

    // Should not throw exception
    expect(fn () => $provider->register())->not->toThrow(Exception::class);
});

test('it boots application services and configures passport', function () {
    $provider = new AppServiceProvider($this->app);

    $provider->boot();

    // Verify Passport is using custom Client model
    expect(Passport::clientModel())->toBe(Client::class);
});

test('it uses custom client model', function () {
    // After booting the application, Passport should use our custom Client
    expect(Passport::clientModel())->toBe(Client::class);
});
