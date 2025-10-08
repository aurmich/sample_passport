<?php

declare(strict_types=1);

use App\Models\Contact;
use App\Models\Survey;

test('it can create a contact', function (): void {
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);

    $contact = Contact::create([
        'survey_id' => $survey->id,
        'name' => 'Mario Rossi',
        'email' => 'mario@test.it',
        'phone' => '+39 123 456 7890',
        'data' => [
            'age' => 35,
            'city' => 'Milano',
        ],
    ]);

    expect($contact)->toBeInstanceOf(Contact::class)
        ->name->toBe('Mario Rossi')
        ->email->toBe('mario@test.it')
        ->phone->toBe('+39 123 456 7890')
        ->data->toBe([
            'age' => 35,
            'city' => 'Milano',
        ]);
});

test('contact belongs to a survey', function (): void {
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);

    $contact = Contact::create([
        'survey_id' => $survey->id,
        'name' => 'Test Contact',
        'email' => 'test@test.it',
    ]);

    expect($contact->survey)->toBeInstanceOf(Survey::class)
        ->id->toBe($survey->id);
});

test('contact has fillable attributes', function (): void {
    $fillable = ['survey_id', 'name', 'email', 'phone', 'data'];

    $contact = new Contact;

    expect($contact->getFillable())->toBe($fillable);
});

test('contact casts data to array', function (): void {
    $survey = Survey::create([
        'name' => 'Test Survey',
        'status' => 'active',
    ]);

    $contact = Contact::create([
        'survey_id' => $survey->id,
        'name' => 'Test',
        'email' => 'test@test.it',
        'data' => [
            'key' => 'value',
        ],
    ]);

    expect($contact->data)->toBeArray()
        ->toBe([
            'key' => 'value',
        ]);
});
