<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('it can create a user', function () {
    $userData = [
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
    ];

    $user = User::factory()->create($userData);

    expect($user)->toBeInstanceOf(User::class)
        ->and($user->name)->toBe($userData['name'])
        ->and($user->email)->toBe($userData['email']);
});

test('it hashes password automatically', function () {
    $user = User::factory()->create([
        'password' => 'plain-password',
    ]);

    expect($user->password)->not->toBe('plain-password')
        ->and(Hash::check('plain-password', $user->password))->toBeTrue();
});

test('it hides password and remember token in array', function () {
    $user = User::factory()->create();

    $array = $user->toArray();

    expect($array)->not->toHaveKey('password')
        ->and($array)->not->toHaveKey('remember_token');
});

test('it casts email_verified_at to datetime', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    expect($user->email_verified_at)->toBeInstanceOf(\Illuminate\Support\Carbon::class);
});

test('it has fillable attributes', function () {
    $user = new User;

    expect($user->getFillable())->toBe(['name', 'email', 'password']);
});

test('it has hidden attributes', function () {
    $user = new User;

    expect($user->getHidden())->toBe(['password', 'remember_token']);
});

test('it uses HasFactory trait', function () {
    expect(class_uses(User::class))->toHaveKey(\Illuminate\Database\Eloquent\Factories\HasFactory::class);
});

test('it uses Notifiable trait', function () {
    expect(class_uses(User::class))->toHaveKey(\Illuminate\Notifications\Notifiable::class);
});

test('it can send notifications', function () {
    $user = User::factory()->create();

    expect(method_exists($user, 'notify'))->toBeTrue()
        ->and(method_exists($user, 'notifyNow'))->toBeTrue();
});

test('it has casts method returning correct array', function () {
    $user = new User;

    $casts = $user->getCasts();

    expect($casts)->toBeArray()
        ->and($casts)->toHaveKey('email_verified_at')
        ->and($casts['email_verified_at'])->toBe('datetime')
        ->and($casts)->toHaveKey('password')
        ->and($casts['password'])->toBe('hashed');
});
