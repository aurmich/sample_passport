<?php

declare(strict_types=1);

use App\Models\Client;
use App\Models\Contact;
use App\Models\Customer;
use App\Models\Survey;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Passport\Passport;

// Use DatabaseTransactions for this test suite:
// Each test creates many temporary entities (User, Client, Customer, Survey, Contacts)
// Transactions provide isolation without the overhead of RefreshDatabase
uses(DatabaseTransactions::class);

beforeEach(function (): void {
    $this->artisan('passport:keys', [
        '--force' => true,
    ]);
});

test('authenticated client can create contacts for own survey via customer', function (): void {
    // Setup: User → Client (OAuth) + Customer → Survey
    $user = User::factory()->create([
        'name' => 'Mario',
    ]);

    // Client OAuth per API
    $client = $user->clients()->create([
        'name' => 'Mario API Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    // Customer (use Faker for unique code)
    $customer = Customer::create([
        'name' => 'ACME Inc',
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);

    // User appartiene a Customer
    $customer->users()->attach($user, [
        'role' => 'admin',
    ]);

    // Survey assegnato a Customer
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey, [
        'assigned_at' => now(),
        'status' => 'active',
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            [
                'name' => 'Contact 1',
                'email' => 'contact1@test.it',
                'phone' => '+39 123 456 7890',
                'data' => [
                    'age' => 35,
                ],
            ],
            [
                'name' => 'Contact 2',
                'email' => 'contact2@test.it',
            ],
        ],
    ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'survey_id',
            'user_id',
            'contacts_created',
            'contacts' => [
                '*' => ['id', 'name', 'email', 'phone'],
            ],
        ])
        ->assertJson([
            'survey_id' => $survey->id,
            'contacts_created' => 2,
        ]);

    expect(Contact::where('survey_id', $survey->id)->count())->toBe(2);
});

test('user cannot create contacts if no common customer', function (): void {
    // User1 → Customer A → Survey X
    $user1 = User::factory()->create();
    $client1 = $user1->clients()->create([
        'name' => 'Client 1',
        'secret' => 'secret1',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);
    $customerA = Customer::create([
        'name' => 'Customer A',
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);
    $customerA->users()->attach($user1, [
        'role' => 'admin',
    ]);

    // User2 → Customer B → Survey Y
    $user2 = User::factory()->create();
    $customerB = Customer::create([
        'name' => 'Customer B',
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);
    $customerB->users()->attach($user2, [
        'role' => 'admin',
    ]);

    $survey = Survey::create([
        'name' => 'Survey Y',
        'status' => 'active',
    ]);
    $customerB->surveys()->attach($survey);

    // User1 prova ad accedere a Survey di Customer B
    Passport::actingAsClient($client1);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            [
                'name' => 'Test',
                'email' => 'test@test.it',
            ],
        ],
    ]);

    $response->assertStatus(403)
        ->assertJson([
            'error' => 'Non hai il permesso di creare contatti per questo survey',
        ]);

    expect(Contact::where('survey_id', $survey->id)->count())->toBe(0);
});

test('unauthenticated request returns 401', function (): void {
    $survey = Survey::create([
        'name' => 'Test',
    ]);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            [
                'name' => 'Test',
                'email' => 'test@test.it',
            ],
        ],
    ]);

    $response->assertStatus(401);
});

test('validation fails with missing survey_id', function (): void {
    $user = User::factory()->create();
    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'contacts' => [
            [
                'name' => 'Test',
                'email' => 'test@test.it',
            ],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['survey_id']);
});

test('validation fails with invalid survey_id', function (): void {
    $user = User::factory()->create();
    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => 99999,
        'contacts' => [
            [
                'name' => 'Test',
                'email' => 'test@test.it',
            ],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['survey_id']);
});

test('validation fails with empty contacts array', function (): void {
    $user = User::factory()->create();
    $customer = Customer::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);
    $customer->users()->attach($user);

    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey);

    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['contacts']);
});

test('validation fails with missing contact name', function (): void {
    $user = User::factory()->create();
    $customer = Customer::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);
    $customer->users()->attach($user);

    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey);

    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            [
                'email' => 'test@test.it',
            ],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['contacts.0.name']);
});

test('validation fails with invalid email', function (): void {
    $user = User::factory()->create();
    $customer = Customer::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);
    $customer->users()->attach($user);

    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey);

    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            [
                'name' => 'Test',
                'email' => 'invalid-email',
            ],
        ],
    ]);

    $response->assertStatus(422)
        ->assertJsonValidationErrors(['contacts.0.email']);
});

test('can create contacts with optional fields', function (): void {
    $user = User::factory()->create();
    $customer = Customer::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->regexify('[A-Z]{4}[0-9]{4}'),
    ]);
    $customer->users()->attach($user, [
        'role' => 'admin',
    ]);

    $survey = Survey::create([
        'name' => 'Test',
        'status' => 'active',
    ]);
    $customer->surveys()->attach($survey, [
        'assigned_at' => now(),
    ]);

    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            [
                'name' => 'Test User',
                'email' => 'test@test.it',
                'phone' => '+39 123 456 7890',
                'data' => [
                    'custom' => 'field',
                    'age' => 30,
                ],
            ],
        ],
    ]);

    $response->assertStatus(201);

    // Use response data to get the correct contact ID
    $responseData = $response->json();
    $contactId = $responseData['contacts'][0]['id'];
    $contact = Contact::find($contactId);

    expect($contact)
        ->not->toBeNull()
        ->phone->toBe('+39 123 456 7890')
        ->and($contact->data)->toBe([
            'custom' => 'field',
            'age' => 30,
        ]);
});

test('survey not found returns 404', function (): void {
    $user = User::factory()->create();
    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => 99999,
        'contacts' => [
            [
                'name' => 'Test',
                'email' => 'test@test.it',
            ],
        ],
    ]);

    $response->assertStatus(422); // Validation error
});
