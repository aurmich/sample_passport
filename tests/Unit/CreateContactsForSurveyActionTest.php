<?php

declare(strict_types=1);

use App\Actions\Survey\CreateContactsForSurveyAction;
use App\Models\Contact;
use App\Models\Survey;

test('action creates contacts for survey', function (): void {
    $survey = Survey::create(['name' => 'Test Survey', 'status' => 'active']);

    $contactsData = [
        [
            'name' => 'Mario Rossi',
            'email' => 'mario@test.it',
            'phone' => '+39 123 456 7890',
            'data' => ['age' => 35],
        ],
        [
            'name' => 'Luigi Verdi',
            'email' => 'luigi@test.it',
            'data' => ['age' => 28],
        ],
    ];

    $action = new CreateContactsForSurveyAction;
    $contacts = $action->execute($survey, $contactsData);

    expect($contacts)->toHaveCount(2);
    expect($contacts->first())->toBeInstanceOf(Contact::class)
        ->survey_id->toBe($survey->id)
        ->name->toBe('Mario Rossi')
        ->email->toBe('mario@test.it')
        ->phone->toBe('+39 123 456 7890');

    expect($contacts->last())
        ->name->toBe('Luigi Verdi')
        ->email->toBe('luigi@test.it')
        ->phone->toBeNull();
});

test('action persists contacts to database', function (): void {
    $survey = Survey::create(['name' => 'Test Survey', 'status' => 'active']);

    $contactsData = [
        ['name' => 'Test User', 'email' => 'test@test.it'],
    ];

    $action = new CreateContactsForSurveyAction;
    $action->execute($survey, $contactsData);

    expect(Contact::where('survey_id', $survey->id)->count())->toBe(1);
    expect(Contact::where('email', 'test@test.it')->first())
        ->toBeInstanceOf(Contact::class)
        ->name->toBe('Test User');
});

test('action handles multiple contacts correctly', function (): void {
    $survey = Survey::create(['name' => 'Test Survey', 'status' => 'active']);

    $contactsData = [];
    for ($i = 1; $i <= 10; $i++) {
        $contactsData[] = [
            'name' => "Contact {$i}",
            'email' => "contact{$i}@test.it",
        ];
    }

    $action = new CreateContactsForSurveyAction;
    $contacts = $action->execute($survey, $contactsData);

    expect($contacts)->toHaveCount(10);
    expect(Contact::where('survey_id', $survey->id)->count())->toBe(10);
});
