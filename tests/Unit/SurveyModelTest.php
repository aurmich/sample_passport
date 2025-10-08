<?php

declare(strict_types=1);

use App\Models\Contact;
use App\Models\Customer;
use App\Models\Survey;

test('it can create a survey', function (): void {
    $survey = Survey::create([
        'name' => 'Test Survey',
        'description' => 'Test Description',
        'status' => 'active',
    ]);

    expect($survey)->toBeInstanceOf(Survey::class)
        ->name->toBe('Test Survey')
        ->description->toBe('Test Description')
        ->status->toBe('active');
});

test('survey can have many customers', function (): void {
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);

    $customer1 = Customer::create([
        'name' => 'Customer 1',
    ]);
    $customer2 = Customer::create([
        'name' => 'Customer 2',
    ]);

    $survey->customers()->attach($customer1);
    $survey->customers()->attach($customer2);

    expect($survey->customers)->toHaveCount(2);
    expect($survey->customers->pluck('name')->toArray())->toContain('Customer 1', 'Customer 2');
});

test('survey has many contacts', function (): void {
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);

    $contact1 = Contact::create([
        'survey_id' => $survey->id,
        'name' => 'Contact 1',
        'email' => 'contact1@test.it',
    ]);
    $contact2 = Contact::create([
        'survey_id' => $survey->id,
        'name' => 'Contact 2',
        'email' => 'contact2@test.it',
    ]);

    expect($survey->contacts)->toHaveCount(2);
    expect($survey->contacts->first()->id)->toBe($contact1->id);
});

test('survey has fillable attributes', function (): void {
    $fillable = ['name', 'description', 'client_id', 'status'];

    $survey = new Survey;

    expect($survey->getFillable())->toBe($fillable);
});

test('survey client_id is nullable', function (): void {
    // Survey può esistere senza Client OAuth
    $survey = Survey::create([
        'name' => 'Survey Without Client',
        'status' => 'active',
    ]);

    expect($survey->client_id)->toBeNull();
    expect($survey->client)->toBeNull();
});
