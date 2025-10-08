<?php

declare(strict_types=1);

use App\Actions\Survey\CreateContactsForSurveyAction;
use App\Models\Contact;
use App\Models\Survey;

test('action creates contacts for survey', function (): void {
    $survey = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);

    $name1 = fake()->name();
    $email1 = fake()->unique()->safeEmail();
    $phone1 = fake()->phoneNumber();
    $name2 = fake()->name();
    $email2 = fake()->unique()->safeEmail();

    $contactsData = [
        [
            'name' => $name1,
            'email' => $email1,
            'phone' => $phone1,
            'data' => [
                'age' => fake()->numberBetween(20, 60),
            ],
        ],
        [
            'name' => $name2,
            'email' => $email2,
            'data' => [
                'age' => fake()->numberBetween(20, 60),
            ],
        ],
    ];

    $action = new CreateContactsForSurveyAction;
    $contacts = $action->execute($survey, $contactsData);

    expect($contacts)->toHaveCount(2);
    expect($contacts->first())->toBeInstanceOf(Contact::class)
        ->survey_id->toBe($survey->id)
        ->name->toBe($name1)
        ->email->toBe($email1)
        ->phone->toBe($phone1);

    expect($contacts->last())
        ->name->toBe($name2)
        ->email->toBe($email2)
        ->phone->toBeNull();
});

test('action persists contacts to database', function (): void {
    $survey = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);

    $name = fake()->name();
    $email = fake()->unique()->safeEmail();

    $contactsData = [
        [
            'name' => $name,
            'email' => $email,
        ],
    ];

    $action = new CreateContactsForSurveyAction;
    $contacts = $action->execute($survey, $contactsData);

    // Query the database to verify persistence
    expect(Contact::where('survey_id', $survey->id)->count())->toBe(1);

    // Use the returned contact ID to avoid email collision
    $contact = Contact::find($contacts->first()->id);
    expect($contact)
        ->toBeInstanceOf(Contact::class)
        ->name->toBe($name)
        ->email->toBe($email);
});

test('action handles multiple contacts correctly', function (): void {
    $survey = Survey::create([
        'name' => fake()->sentence(),
        'status' => 'active',
    ]);

    $contactsData = [];
    for ($i = 1; $i <= 10; $i++) {
        $contactsData[] = [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
        ];
    }

    $action = new CreateContactsForSurveyAction;
    $contacts = $action->execute($survey, $contactsData);

    expect($contacts)->toHaveCount(10);
    expect(Contact::where('survey_id', $survey->id)->count())->toBe(10);
});
