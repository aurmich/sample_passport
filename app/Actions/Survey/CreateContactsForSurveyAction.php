<?php

declare(strict_types=1);

namespace App\Actions\Survey;

use App\Models\Contact;
use App\Models\Survey;
use Illuminate\Support\Collection;
use Spatie\QueueableAction\QueueableAction;

final class CreateContactsForSurveyAction
{
    use QueueableAction;

    /**
     * Create multiple contacts for a survey.
     *
     * @param  array<int, array{name: string, email: string, phone?: string, data?: array<string, mixed>}>  $contactsData
     *
     * @return Collection<int, Contact>
     */
    public function execute(Survey $survey, array $contactsData): Collection
    {
        /** @var Collection<int, Contact> $contacts */
        $contacts = collect();

        foreach ($contactsData as $contactData) {
            $contact = Contact::create([
                'survey_id' => $survey->id,
                'name' => $contactData['name'],
                'email' => $contactData['email'],
                'phone' => $contactData['phone'] ?? null,
                'data' => $contactData['data'] ?? [],
            ]);

            $contacts->push($contact);
        }

        return $contacts;
    }
}
