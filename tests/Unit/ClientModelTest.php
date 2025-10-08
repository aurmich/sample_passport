<?php

declare(strict_types=1);

use App\Models\Client;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    // Clear permission cache
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    // Create permissions - use firstOrCreate to avoid unique constraint issues
    Permission::firstOrCreate(
        [
            'name' => 'test.permission',
            'guard_name' => 'api',
        ],
        [
            'name' => 'test.permission',
            'guard_name' => 'api',
        ]
    );
    Permission::firstOrCreate(
        [
            'name' => 'another.permission',
            'guard_name' => 'api',
        ],
        [
            'name' => 'another.permission',
            'guard_name' => 'api',
        ]
    );

    // Create role
    $role = Role::firstOrCreate(
        [
            'name' => 'test-role',
            'guard_name' => 'api',
        ],
        [
            'name' => 'test-role',
            'guard_name' => 'api',
        ]
    );

    // Sync permissions to role
    $role->syncPermissions(['test.permission']);

    // Create client
    $this->client = Client::create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);
});

test('it can assign a role to client', function () {
    $this->client->assignRole('test-role');

    expect($this->client->hasRole('test-role'))->toBeTrue();
});

test('it can give permission to client', function () {
    $this->client->givePermissionTo('test.permission');

    expect($this->client->hasPermissionTo('test.permission'))->toBeTrue();
});

test('it inherits permissions from role', function () {
    $this->client->assignRole('test-role');

    expect($this->client->hasPermissionTo('test.permission'))->toBeTrue();
});

test('it returns false for permission not assigned', function () {
    expect($this->client->hasPermissionTo('another.permission'))->toBeFalse();
});

test('it can check ability with can method', function () {
    $this->client->givePermissionTo('test.permission');

    expect($this->client->can('test.permission'))->toBeTrue();
    expect($this->client->can('another.permission'))->toBeFalse();
});

test('it can check multiple abilities with canAny method', function () {
    $this->client->givePermissionTo('test.permission');

    expect($this->client->canAny(['test.permission', 'another.permission']))->toBeTrue();
    expect($this->client->canAny(['another.permission']))->toBeFalse();
});

test('it can check inability with cant method', function () {
    expect($this->client->cant('test.permission'))->toBeTrue();

    $this->client->givePermissionTo('test.permission');

    expect($this->client->cant('test.permission'))->toBeFalse();
});

test('it can check inability with cannot method', function () {
    expect($this->client->cannot('test.permission'))->toBeTrue();

    $this->client->givePermissionTo('test.permission');

    expect($this->client->cannot('test.permission'))->toBeFalse();
});

test('it returns all permissions', function () {
    $this->client->givePermissionTo(['test.permission', 'another.permission']);

    $permissions = $this->client->getAllPermissions();

    expect($permissions)->toHaveCount(2);
    expect($permissions->pluck('name')->contains('test.permission'))->toBeTrue();
    expect($permissions->pluck('name')->contains('another.permission'))->toBeTrue();
});

test('it returns role names', function () {
    Role::firstOrCreate([
        'name' => 'role1',
        'guard_name' => 'api',
    ]);
    Role::firstOrCreate([
        'name' => 'role2',
        'guard_name' => 'api',
    ]);

    $this->client->assignRole(['role1', 'role2']);

    $roleNames = $this->client->getRoleNames();

    expect($roleNames)->toHaveCount(2);
    expect($roleNames->contains('role1'))->toBeTrue();
    expect($roleNames->contains('role2'))->toBeTrue();
});

test('it has correct guard name', function () {
    expect($this->client->guard_name)->toBe('api');
});

test('it can check ability with array of abilities', function () {
    Permission::firstOrCreate([
        'name' => 'extra.permission',
        'guard_name' => 'api',
    ]);

    $this->client->givePermissionTo('test.permission');

    // Test array of abilities with can()
    expect($this->client->can(['test.permission', 'another.permission']))->toBeTrue();
    expect($this->client->can(['another.permission', 'extra.permission']))->toBeFalse();
});

test('it can check ability with single string', function () {
    $this->client->givePermissionTo('test.permission');

    expect($this->client->can('test.permission'))->toBeTrue();
    expect($this->client->can('another.permission'))->toBeFalse();
});

test('it can check ability with empty array', function () {
    $this->client->givePermissionTo('test.permission');

    expect($this->client->can([]))->toBeFalse();
});

test('canAny returns false for empty array', function () {
    expect($this->client->canAny([]))->toBeFalse();
});

test('canAny with single permission', function () {
    $this->client->givePermissionTo('test.permission');

    expect($this->client->canAny(['test.permission']))->toBeTrue();
    expect($this->client->canAny(['another.permission']))->toBeFalse();
});

test('cant with array of abilities', function () {
    expect($this->client->cant(['test.permission']))->toBeTrue();

    $this->client->givePermissionTo('test.permission');

    expect($this->client->cant(['test.permission']))->toBeFalse();
});

test('cannot with array of abilities', function () {
    expect($this->client->cannot(['test.permission']))->toBeTrue();

    $this->client->givePermissionTo('test.permission');

    expect($this->client->cannot(['test.permission']))->toBeFalse();
});
