<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\Survey;
use App\Models\User;

test('it can create a customer', function (): void {
    $customerData = [
        'name' => fake()->company(),
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
        'vat_number' => fake()->regexify('[A-Z]{2}[0-9]{11}'),
        'email' => fake()->unique()->companyEmail(),
        'status' => 'active',
    ];

    $customer = Customer::create($customerData);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->name->toBe($customerData['name'])
        ->code->toBe($customerData['code'])
        ->vat_number->toBe($customerData['vat_number'])
        ->email->toBe($customerData['email']);
    expect($customer->getAttribute('status'))->toBe('active');
});

test('customer has many users', function (): void {
    $customer = Customer::create([
        'name' => fake()->company(),
    ]);
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $customer->users()->attach($user1, [
        'role' => 'admin',
    ]);
    $customer->users()->attach($user2, [
        'role' => 'member',
    ]);

    // Ricarica per avere pivot data
    $customer = $customer->fresh();

    expect($customer->users)->toHaveCount(2);
    expect($customer->users->first()->pivot->role)->toBe('admin');
});

test('customer has many surveys', function (): void {
    $customer = Customer::create([
        'name' => fake()->company(),
    ]);

    $survey1 = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);
    $survey2 = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);

    $customer->surveys()->attach($survey1, [
        'assigned_at' => now(),
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey2, [
        'assigned_at' => now(),
        'status' => 'active',
    ]);

    // Ricarica per avere pivot data
    $customer = $customer->fresh();

    expect($customer->surveys)->toHaveCount(2);
    expect($customer->surveys->first()->pivot->assigned_at)->not->toBeNull();
});

test('user belongs to many customers', function (): void {
    $user = User::factory()->create();

    $customer1 = Customer::create([
        'name' => fake()->company(),
    ]);
    $customer2 = Customer::create([
        'name' => fake()->company(),
    ]);

    $user->customers()->attach($customer1, [
        'role' => 'admin',
    ]);
    $user->customers()->attach($customer2, [
        'role' => 'member',
    ]);

    expect($user->customers)->toHaveCount(2);
    expect($user->customers->pluck('name'))->toHaveCount(2);
});

test('survey belongs to many customers', function (): void {
    $survey = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);

    $customer1 = Customer::create([
        'name' => fake()->company(),
    ]);
    $customer2 = Customer::create([
        'name' => fake()->company(),
    ]);

    $survey->customers()->attach($customer1);
    $survey->customers()->attach($customer2);

    expect($survey->customers)->toHaveCount(2);
});

test('customer user pivot has role', function (): void {
    $customer = Customer::create([
        'name' => fake()->company(),
    ]);
    $user = User::factory()->create();

    $customer->users()->attach($user, [
        'role' => 'manager',
    ]);

    // Ricarica per avere pivot data
    $customer = $customer->fresh();
    $pivot = $customer->users()->first()->pivot;

    expect($pivot->role)->toBe('manager');
});

test('customer survey pivot has metadata', function (): void {
    $customer = Customer::create([
        'name' => fake()->company(),
    ]);
    $survey = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);

    $customer->surveys()->attach($survey, [
        'assigned_at' => now(),
        'status' => 'active',
    ]);

    // Ricarica per avere pivot data
    $customer = $customer->fresh();
    $pivot = $customer->surveys()->first()->pivot;

    expect($pivot->assigned_at)->not->toBeNull();
    expect($pivot->status)->toBe('active');
});
