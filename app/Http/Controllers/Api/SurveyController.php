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
    ) {}

    /**
     * Create contacts for a survey.
     *
     * OWNERSHIP CHAIN:
     * User → possiede → Client (owner_id/owner_type) → possiede → Survey (client_id)
     */
    public function createContacts(CreateContactsRequest $request): JsonResponse
    {
        $client = $this->authenticateClient();
        if ($client instanceof JsonResponse) {
            return $client;
        }

        $user = $this->getClientOwner($client);
        if ($user instanceof JsonResponse) {
            return $user;
        }

        /** @var Survey $survey */
        $survey = Survey::findOrFail($request->validated()['survey_id']);

        $authResult = $this->authorizeUserForSurvey($user, $survey);
        if ($authResult instanceof JsonResponse) {
            return $authResult;
        }

        $validated = $request->validated();
        /** @var array<int, array{name: string, email: string, phone?: string, data?: array<string, mixed>}> $contactsData */
        $contactsData = $validated['contacts'];
        $contacts = $this->createContacts->execute($survey, $contactsData);

        return $this->buildSuccessResponse($client, $user, $survey, $contacts);
    }

    /**
     * Authenticate the OAuth2 client.
     */
    private function authenticateClient(): \App\Models\Client|JsonResponse
    {
        $guard = Auth::guard('api');
        
        if (! $guard instanceof \Laravel\Passport\Guards\TokenGuard) {
            return response()->json(['error' => 'Guard non supportato'], 500);
        }
        
        $client = $guard->client();

        if ($client === null) {
            return response()->json(['error' => 'Client non autenticato'], 401);
        }

        return $client;
    }

    /**
     * Get the client owner (User).
     */
    private function getClientOwner(\App\Models\Client $client): \App\Models\User|JsonResponse
    {
        $user = $client->owner;

        if ($user === null) {
            return response()->json(['error' => 'Client non ha un owner associato'], 401);
        }

        assert($user instanceof \App\Models\User);

        return $user;
    }

    /**
     * Authorize user for survey access.
     */
    private function authorizeUserForSurvey(\App\Models\User $user, Survey $survey): true|JsonResponse
    {
        if (Gate::forUser($user)->allows('createContacts', $survey)) {
            return true;
        }

        $userCustomers = $user->customers;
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

    /**
     * Build success response.
     *
     * @param  \Illuminate\Support\Collection<int, \App\Models\Contact>  $contacts
     */
    private function buildSuccessResponse(\App\Models\Client $client, \App\Models\User $user, Survey $survey, $contacts): JsonResponse
    {
        $userCustomers = $user->customers;
        $surveyCustomers = $survey->customers;

        return response()->json([
            'message' => 'Contatti creati con successo',
            'survey_id' => $survey->id,
            'user_id' => $user->id,
            'user_name' => $user->name,
            'client_id' => $client->id,
            'customers' => $userCustomers->pluck('name'),
            'survey_customers' => $surveyCustomers->pluck('name'),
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
