# Survey Contacts API - Guida Completa

## Panoramica

Sistema completo per la gestione di Survey e Contacts con:
- **Client Credentials OAuth2** per autenticazione Machine-to-Machine (M2M)
- **Ownership Chain a 4 livelli**: User → Client → Survey → Contacts
- **Policy-based Authorization** per controllo accessi a livello Client
- **QueueableActions** per logica di business
- **Request Validation** per validazione dati

## 🎯 Ownership Chain: User → Client → Survey → Contacts

> **CONCETTO CHIAVE:** Ownership a 4 livelli con ownership transitiva

**Ownership Chain Completa:**
```
User (owner finale)
  │ setta owner_id/owner_type nel Client
  ▼
Client (oauth_clients)
  │ appartiene a User, possiede Surveys
  ▼
Survey (client_id FK)
  │ appartiene a Client, contiene Contacts
  ▼
Contact (survey_id FK)
```

**IMPORTANTE:**
- ✅ **User** possiede **Client** (tramite owner_id/owner_type settati dallo User)
- ✅ **Client** possiede **Survey** (tramite client_id)
- ✅ **Ownership transitiva**: User → Client → Survey → Contacts
- ✅ **Policy** verifica a livello Client (autenticazione OAuth2)

Vedi: [`docs/ownership-chain.md`](./ownership-chain.md) per dettagli completi.

### ⚠️ REQUISITO CRITICO: Client DEVE Avere un Owner

**Errore Comune:**
```json
{
  "error": "Client non ha un owner associato"
}
```

Questo errore si verifica quando un client OAuth2 è stato creato **senza owner** (`owner_id` e `owner_type` NULL).

**Causa:** Il comando standard `php artisan passport:client --client` crea client senza owner.

**Soluzione:** Assegnare un owner al client:
```php
php artisan tinker
DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,  // ID utente proprietario
    ]);
```

**Documentazione completa:** [`docs/oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md)

## Architettura

### Models

#### User
```php
class User extends Authenticatable
{
    public function clients(): MorphMany     // ✅ User POSSIEDE Clients
    public function surveys(): HasManyThrough  // ✅ User può accedere ai Surveys tramite Clients
}
```

**Relazioni:**
- User → Clients (polymorphic via owner_id/owner_type)
- User → Surveys (hasManyThrough via Clients)

#### Client
```php
class Client extends BaseClient
{
    public function owner(): MorphTo      // ✅ APPARTIENE a User
    public function surveys(): HasMany    // ✅ POSSIEDE Surveys
}
```

**Relazioni:**
- Client → User (polymorphic owner)
- Client → Surveys (hasMany)

#### Survey
```php
class Survey extends Model
{
    protected $fillable = ['name', 'description', 'client_id', 'status'];
    
    public function client(): BelongsTo    // ✅ APPARTIENE a Client
    public function owner(): ?User         // ✅ Risale allo User finale
    public function contacts(): HasMany    // ✅ CONTIENE Contacts
}
```

**Ownership Chain**: 
- `Survey.client_id` → `oauth_clients.id` (Client possiede Survey)
- `Client.owner_id/owner_type` → `users.id` (User possiede Client)
- **Transitiva**: User → Client → Survey

#### Contact
```php
class Contact extends Model
{
    protected $fillable = ['survey_id', 'name', 'email', 'phone', 'data'];
    
    protected $casts = ['data' => 'array'];  // JSON field
    
    public function survey(): BelongsTo
}
```

### Policy

#### SurveyPolicy
```php
class SurveyPolicy
{
    public function createContacts(?Client $client, Survey $survey): bool
    {
        // ✅ Verifica ownership diretta del Client
        // (Il Client appartiene a uno User, ma qui verifichiamo il Client)
        return $survey->client_id == $client->id;
    }
}
```

**Logica di autorizzazione (Ownership Chain):**
- ✅ CLIENT può operare solo sui survey che **possiede direttamente**
- ❌ CLIENT non può operare su survey di altri client
- ✅ Verifica: `$survey->client_id === $client->id`
- 🎯 **Ownership transitiva**: User possiede Client, Client possiede Survey
- 📝 **Policy verifica** a livello Client (autenticazione OAuth2)

### Action

#### CreateContactsForSurveyAction
```php
class CreateContactsForSurveyAction
{
    use QueueableAction;
    
    public function execute(Survey $survey, array $contactsData): Collection
    {
        // Crea i contatti in batch
        // Ritorna la collection di contatti creati
    }
}
```

**Vantaggi:**
- Logica isolata e testabile
- Può essere messa in coda per operazioni massive
- Riutilizzabile in diversi contesti

### Controller

#### SurveyController
```php
class SurveyController extends Controller
{
    public function createContacts(CreateContactsRequest $request): JsonResponse
    {
        // 1. Identifica il CLIENT autenticato (CLIENT = OWNER in M2M)
        $client = Auth::guard('api')->client();
        
        // 2. Trova il Survey richiesto
        $survey = Survey::findOrFail($request->validated()['survey_id']);
        
        // 3. Policy Check: Il CLIENT È IL PROPRIETARIO di questo survey?
        if (!Gate::forUser($client)->allows('createContacts', $survey)) {
            return response()->json([
                'error' => 'Permesso negato',
                'your_client_id' => $client->id,
                'survey_owner_id' => $survey->client_id,
            ], 403);
        }
        
        // 4. CLIENT È L'OWNER: crea i contatti
        $contacts = $this->createContacts->execute($survey, $contactsData);
        
        return response()->json([
            'contacts_created' => $contacts->count(),
            'owner_client_id' => $client->id,  // ✅ TU SEI L'OWNER
        ], 201);
    }
}
```

**Flow con Ownership Chain:**
1. ✅ Recupera **CLIENT** autenticato via OAuth2 token
2. ✅ Trova il Survey richiesto
3. ✅ Policy verifica: **CLIENT possiede il Survey?** (`$survey->client_id === $client->id`)
4. ✅ Crea i contatti tramite Action (Client agisce per conto dello User owner)
5. ✅ Ritorna risposta con `client_id` e `client_owner` (User finale)

**Ownership Transitiva:**
- Contact → Survey → Client → User
- User è l'owner finale (ha settato owner_id/owner_type nel Client)
- Policy verifica a livello Client (autenticazione OAuth2)
- Client agisce **per conto** del suo owner User

### Request Validation

#### CreateContactsRequest
```php
class CreateContactsRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'survey_id' => 'required|integer|exists:surveys,id',
            'contacts' => 'required|array|min:1',
            'contacts.*.name' => 'required|string|max:255',
            'contacts.*.email' => 'required|email|max:255',
            'contacts.*.phone' => 'nullable|string|max:50',
            'contacts.*.data' => 'nullable|array',
        ];
    }
}
```

**Validazioni:**
- `survey_id` deve esistere nel database
- `contacts` deve essere un array con almeno 1 elemento
- Ogni contatto deve avere nome e email validi
- `phone` e `data` sono opzionali

## API Endpoint

### POST `/api/surveys/contacts`

Crea contatti per un survey specifico.

**Authentication:** Bearer Token (Client Credentials)

**Request Body:**
```json
{
  "survey_id": 1,
  "contacts": [
    {
      "name": "Mario Rossi",
      "email": "mario.rossi@example.com",
      "phone": "+39 123 456 7890",
      "data": {
        "age": 35,
        "city": "Milano"
      }
    },
    {
      "name": "Luigi Verdi",
      "email": "luigi.verdi@example.com",
      "phone": "+39 098 765 4321",
      "data": {
        "age": 28,
        "city": "Roma"
      }
    }
  ]
}
```

**Success Response (201):**
```json
{
  "message": "Contatti creati con successo",
  "survey_id": 1,
  "contacts_created": 2,
  "contacts": [
    {
      "id": 1,
      "name": "Mario Rossi",
      "email": "mario.rossi@example.com",
      "phone": "+39 123 456 7890"
    },
    {
      "id": 2,
      "name": "Luigi Verdi",
      "email": "luigi.verdi@example.com",
      "phone": "+39 098 765 4321"
    }
  ]
}
```

**Error Responses:**

**401 Unauthorized:**
```json
{
  "error": "Client non autenticato"
}
```

**403 Forbidden:**
```json
{
  "error": "Non hai il permesso di creare contatti per questo survey",
  "survey_id": 1,
  "your_client_id": "0199ba89-xxxx-xxxx",
  "survey_owner_id": "other-client-id"
}
```

**404 Not Found:**
```json
{
  "message": "No query results for model [App\\Models\\Survey] 999"
}
```

**422 Validation Error:**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "survey_id": ["Il survey_id è obbligatorio"],
    "contacts": ["L'array contacts è obbligatorio"],
    "contacts.0.email": ["L'email deve essere valida"]
  }
}
```

## Script PHP Unificato

### `extras/create_survey_contacts.php`

Script CLI che sostituisce tutti i file precedenti in `extras/`:

**Cosa fa:**
1. ✅ Ottiene access token via Client Credentials Grant
2. ✅ Invia `survey_id` e array `contacts` via POST
3. ✅ Gestisce tutti gli status code (201, 403, 404, 422)
4. ✅ Output colorato e dettagliato

**Utilizzo:**
```bash
# Configura le credenziali nel file
# Poi esegui:
php extras/create_survey_contacts.php
```

**Esempio Output:**
```
🔐 STEP 1: Ottenimento access token via Client Credentials
======================================================================
✅ Token ottenuto con successo!
   Token Type: Bearer
   Expires In: 31536000 secondi
   Access Token: eyJ0eXAiOiJKV1QiLCJhbGc...

📝 STEP 2: Creazione contatti per il survey
======================================================================
Survey ID: 1
Numero contatti: 3

✅ Contatti creati con successo!

Risposta server:
{
    "message": "Contatti creati con successo",
    "survey_id": 1,
    "contacts_created": 3,
    "contacts": [...]
}
```

## Database Schema

### surveys
```sql
CREATE TABLE surveys (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    client_id UUID NOT NULL,
    status VARCHAR(255) DEFAULT 'active',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES oauth_clients(id) ON DELETE CASCADE
);
```

### contacts
```sql
CREATE TABLE contacts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    survey_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    data JSON,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE,
    INDEX idx_survey_id (survey_id),
    INDEX idx_email (email)
);
```

## Setup e Testing

### 1. Esegui Migrazioni
```bash
php artisan migrate
```

### 2. Crea Dati di Test
```bash
php artisan db:seed --class=SurveySeeder
```

Questo crea 3 survey di esempio associati al client hardcoded negli script.

### 3. Avvia il Server
```bash
php artisan serve
```

### 4. Esegui lo Script
```bash
php extras/create_survey_contacts.php
```

## Testing con Pest

### Test Policy
```php
test('client can create contacts for own survey', function () {
    $client = Client::factory()->create();
    $survey = Survey::factory()->create(['client_id' => $client->id]);
    
    expect($client->can('createContacts', $survey))->toBeTrue();
});

test('client cannot create contacts for other survey', function () {
    $client = Client::factory()->create();
    $otherClient = Client::factory()->create();
    $survey = Survey::factory()->create(['client_id' => $otherClient->id]);
    
    expect($client->can('createContacts', $survey))->toBeFalse();
});
```

### Test Action
```php
test('create contacts action works', function () {
    $survey = Survey::factory()->create();
    
    $contactsData = [
        ['name' => 'Test', 'email' => 'test@example.com'],
    ];
    
    $action = new CreateContactsForSurveyAction();
    $contacts = $action->execute($survey, $contactsData);
    
    expect($contacts)->toHaveCount(1);
    expect($contacts->first()->survey_id)->toBe($survey->id);
});
```

### Test Endpoint
```php
test('create contacts endpoint works', function () {
    $client = Client::factory()->create();
    $survey = Survey::factory()->create(['client_id' => $client->id]);
    
    Passport::actingAsClient($client);
    
    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            ['name' => 'Test', 'email' => 'test@example.com'],
        ],
    ]);
    
    $response->assertStatus(201)
        ->assertJson(['contacts_created' => 1]);
});

test('create contacts denies unauthorized client', function () {
    $client = Client::factory()->create();
    $otherClient = Client::factory()->create();
    $survey = Survey::factory()->create(['client_id' => $otherClient->id]);
    
    Passport::actingAsClient($client);
    
    $response = $this->postJson('/api/surveys/contacts', [
        'survey_id' => $survey->id,
        'contacts' => [
            ['name' => 'Test', 'email' => 'test@example.com'],
        ],
    ]);
    
    $response->assertStatus(403)
        ->assertJson(['error' => 'Non hai il permesso di creare contatti per questo survey']);
});
```

## Sicurezza

### Policy-based Authorization ✅
- Il client può modificare solo i propri survey
- Verifica automatica tramite Gate in controller

### Validation ✅
- Tutti i campi validati tramite FormRequest
- Controllo esistenza survey nel database
- Email validation per ogni contatto

### OAuth2 Authentication ✅
- Client Credentials Grant per autenticazione M2M
- Token Bearer obbligatorio
- Middleware `client` su tutte le route

## Best Practices Implementate

### 1. Single Responsibility ✅
- **Policy**: solo logica di autorizzazione
- **Action**: solo creazione contatti
- **Controller**: solo coordinamento
- **Request**: solo validazione

### 2. Type Safety ✅
```php
declare(strict_types=1);  // In tutti i file

public function execute(Survey $survey, array $contactsData): Collection
```

### 3. Dependency Injection ✅
```php
public function __construct(
    private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
    private readonly CreateContactsForSurveyAction $createContacts,
) {}
```

### 4. Explicit Error Messages ✅
```php
return response()->json([
    'error' => 'Non hai il permesso',
    'survey_id' => $survey->id,
    'your_client_id' => $client->id,
    'survey_owner_id' => $survey->client_id,
], 403);
```

## Possibili Estensioni

### 1. Bulk Import con Queue
```php
// Metti in coda per grandi volumi
$this->createContacts
    ->onQueue('contacts-import')
    ->execute($survey, $contacts);
```

### 2. Validazione Email Avanzata
```php
'contacts.*.email' => [
    'required',
    'email:rfc,dns',  // Verifica DNS
    Rule::unique('contacts')->where('survey_id', $surveyId),
],
```

### 3. Rate Limiting
```php
Route::middleware(['client', 'throttle:60,1'])
    ->post('/contacts', [SurveyController::class, 'createContacts']);
```

### 4. Events & Notifications
```php
event(new ContactsCreated($survey, $contacts));

// Listener invia notifica al proprietario del survey
```

## Collegamenti Correlati

- [QueueableActions Guide](./queueable-actions.md) - Pattern Actions
- [API Architecture](./api-architecture.md) - Architettura generale
- [Spatie Permission](./spatie-permission-passport.md) - Sistema permessi

## Conclusioni

Sistema completo e robusto per:
- ✅ Autenticazione OAuth2 Client Credentials
- ✅ Autorizzazione basata su Policy
- ✅ Validazione completa dei dati
- ✅ Logica di business isolata in Actions
- ✅ Script PHP unificato per testing
- ✅ Type safety e best practices

**Pronto per produzione!** 🚀

