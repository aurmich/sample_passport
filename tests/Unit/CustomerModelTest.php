<?php

declare(strict_types=1);

use App\Models\Customer;
use App\Models\Survey;
use App\Models\User;

test('it can create a customer', function (): void {
    $customer = Customer::create([
        'name' => 'ACME Inc',
        'code' => 'ACME',
        'vat_number' => 'IT12345678901',
        'email' => 'info@acme.com',
        'status' => 'active',
    ]);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->name->toBe('ACME Inc')
        ->code->toBe('ACME');
    expect($customer->getAttribute('status'))->toBe('active');
});

test('customer has many users', function (): void {
    $customer = Customer::create(['name' => 'ACME Inc']);
    
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    
    $customer->users()->attach($user1, ['role' => 'admin']);
    $customer->users()->attach($user2, ['role' => 'member']);

    // Ricarica per avere pivot data
    $customer = $customer->fresh();
    
    expect($customer->users)->toHaveCount(2);
    expect($customer->users->first()->pivot->role)->toBe('admin');
});

test('customer has many surveys', function (): void {
    $customer = Customer::create(['name' => 'ACME Inc']);
    
    $survey1 = Survey::create(['name' => 'Survey 1', 'status' => 'active']);
    $survey2 = Survey::create(['name' => 'Survey 2', 'status' => 'active']);
    
    $customer->surveys()->attach($survey1, ['assigned_at' => now(), 'status' => 'active']);
    $customer->surveys()->attach($survey2, ['assigned_at' => now(), 'status' => 'active']);

    // Ricarica per avere pivot data
    $customer = $customer->fresh();
    
    expect($customer->surveys)->toHaveCount(2);
    expect($customer->surveys->first()->pivot->assigned_at)->not->toBeNull();
});

test('user belongs to many customers', function (): void {
    $user = User::factory()->create();

    $customer1 = Customer::create(['name' => 'ACME Inc']);
    $customer2 = Customer::create(['name' => 'Tech Corp']);

    $user->customers()->attach($customer1, ['role' => 'admin']);
    $user->customers()->attach($customer2, ['role' => 'member']);

    expect($user->customers)->toHaveCount(2);
    expect($user->customers->pluck('name')->toArray())->toContain('ACME Inc', 'Tech Corp');
});

test('survey belongs to many customers', function (): void {
    $survey = Survey::create(['name' => 'Shared Survey', 'status' => 'active']);

    $customer1 = Customer::create(['name' => 'ACME Inc']);
    $customer2 = Customer::create(['name' => 'Tech Corp']);

    $survey->customers()->attach($customer1);
    $survey->customers()->attach($customer2);

    expect($survey->customers)->toHaveCount(2);
});

test('customer user pivot has role', function (): void {
    $customer = Customer::create(['name' => 'ACME Inc']);
    $user = User::factory()->create();
    
    $customer->users()->attach($user, ['role' => 'manager']);
    
    // Ricarica per avere pivot data
    $customer = $customer->fresh();
    $pivot = $customer->users()->first()->pivot;
    
    expect($pivot->role)->toBe('manager');
});

test('customer survey pivot has metadata', function (): void {
    $customer = Customer::create(['name' => 'ACME Inc']);
    $survey = Survey::create(['name' => 'Test', 'status' => 'active']);
    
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
