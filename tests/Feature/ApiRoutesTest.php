<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Passport\Passport;

// Use DatabaseTransactions: ogni test crea un Client temporaneo
// Rollback automatico fornisce isolamento senza overhead RefreshDatabase
uses(DatabaseTransactions::class);

beforeEach(function () {
    // Install Passport keys
    $this->artisan('passport:keys', [
        '--force' => true,
    ]);

    // Create a basic client - verrà rollback automaticamente dopo ogni test
    $this->client = Client::create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);
});

test('ping endpoint returns pong', function () {
    Passport::actingAsClient($this->client);

    $response = $this->getJson('/api/ping');

    $response->assertOk()
        ->assertJson([
            'pong' => true,
        ])
        ->assertJsonStructure([
            'pong',
            'client_id',
        ]);
});

test('test endpoint returns client info', function () {
    Passport::actingAsClient($this->client);

    $response = $this->getJson('/api/test');

    $response->assertOk()
        ->assertJsonStructure([
            'client_id',
            'client' => ['id', 'name'],
            'user',
        ])
        ->assertJson([
            'user' => null, // Client credentials grant has no user
        ]);
});

test('test client endpoint returns client credentials info', function () {
    Passport::actingAsClient($this->client);

    $response = $this->getJson('/api/test-client');

    $response->assertOk()
        ->assertJsonStructure([
            'client_id',
            'client' => ['id', 'name'],
            'user',
            'grant',
        ])
        ->assertJson([
            'user' => null,
            'grant' => 'client_credentials',
        ]);
});

test('api routes require authentication', function () {
    $response = $this->getJson('/api/ping');

    $response->assertStatus(401);
});

test('test endpoint returns correct client id', function () {
    Passport::actingAsClient($this->client);

    $response = $this->getJson('/api/test');

    $response->assertOk()
        ->assertJson([
            'client_id' => $this->client->id,
            'client' => [
                'id' => $this->client->id,
                'name' => 'Test Client',
            ],
        ]);
});
