<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Actions\Survey\CreateContactsForSurveyAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateContactsRequest;
use App\Models\Survey;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

final class SurveyController extends Controller
{
    public function __construct(
        private readonly CreateContactsForSurveyAction $createContacts,
    ) {
    }

    /**
     * Create contacts for a survey.
     *
     * OWNERSHIP CHAIN:
     * User → possiede → Client (owner_id/owner_type) → possiede → Survey (client_id)
     *
     * Authorization Flow:
     * 1. Client autenticato con OAuth2 token
     * 2. Policy verifica: $survey->client_id === $client->id
     * 3. Client agisce per conto del suo owner (User che ha settato owner_id/owner_type)
     * 4. Ownership transitiva: Survey → Client → User
     */
    public function createContacts(CreateContactsRequest $request): JsonResponse
    {
        // 1. Identifica il CLIENT autenticato via OAuth2
        $client = Auth::guard('api')->client();

        if ($client === null) {
            return response()->json([
                'error' => 'Client non autenticato',
            ], 401);
        }

        // 2. Risali allo USER finale (owner del Client)
        //    Ownership chain: Survey → Client → User
        $user = $client->owner;

        if ($user === null) {
            return response()->json([
                'error' => 'Client non ha un owner associato',
            ], 401);
        }

        // 3. Trova il Survey richiesto
        /** @var Survey $survey */
        $survey = Survey::findOrFail($request->validated()['survey_id']);

        // 4. Policy Check: User ha accesso al Survey tramite Customer?
        //    Verifica: User e Survey devono avere almeno 1 Customer in comune
        if (! Gate::forUser($user)->allows('createContacts', $survey)) {
            /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Customer> $userCustomers */
            $userCustomers = $user->customers;
            /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Customer> $surveyCustomers */
            $surveyCustomers = $survey->customers;

            return response()->json([
                'error' => 'Non hai il permesso di creare contatti per questo survey',
                'survey_id' => $survey->id,
                'your_user_id' => $user->id,
                'your_customers' => $userCustomers->pluck('name'),
                'survey_customers' => $surveyCustomers->pluck('name'),
                'explanation' => 'Non hai customers in comune con il survey',
            ], 403);
        }

        // 5. Autorizzato: USER possiede il Survey (tramite Client)
        //    Crea i contatti
        $validated = $request->validated();
        /** @var array<int, array{name: string, email: string, phone?: string, data?: array<string, mixed>}> $contactsData */
        $contactsData = $validated['contacts'];
        $contacts = $this->createContacts->execute($survey, $contactsData);

        /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Customer> $userCustomers */
        $userCustomers = $user->customers;
        /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Customer> $surveyCustomers */
        $surveyCustomers = $survey->customers;

        return response()->json([
            'message' => 'Contatti creati con successo',
            'survey_id' => $survey->id,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'client_id' => $client->id,
            'customers' => $userCustomers->pluck('name'),  // Customers dello User
            'survey_customers' => $surveyCustomers->pluck('name'),  // Customers del Survey
            'contacts_created' => $contacts->count(),
            'contacts' => $contacts->map(static fn ($contact): array => [
                'id' => $contact->id,
                'name' => $contact->name,
                'email' => $contact->email,
                'phone' => $contact->phone,
            ]),
        ], 201);
    }
}
