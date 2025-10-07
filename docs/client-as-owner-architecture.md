# Architettura Ownership Chain: User → Client → Survey

## 🎯 Concetto Fondamentale

> **OWNERSHIP CHAIN CORRETTA:**  
> **User → possiede → Client → possiede → Survey → contiene → Contacts**

**IMPORTANTE:**
- ✅ **User** setta `owner_id` e `owner_type` nel **Client**
- ✅ **Client** appartiene allo **User** (polymorphic relation)
- ✅ **Client** possiede **Survey** (tramite `client_id`)
- ✅ **Owner finale** = User (ownership transitiva)

## 🏗️ Ownership Chain Completa

### Struttura a 4 Livelli

```
┌──────────────────────────────────────────────────────┐
│ Level 1: USER (Owner Finale)                        │
│ - Tabella: users                                     │
│ - Setta: owner_id, owner_type nel Client             │
└──────────────────┬───────────────────────────────────┘
                   │
                   ▼ owner_id/owner_type (polymorphic)
┌──────────────────────────────────────────────────────┐
│ Level 2: CLIENT (Owned by User, Owns Surveys)       │
│ - Tabella: oauth_clients                            │
│ - owner_type = "App\Models\User"                    │
│ - owner_id = User.id                                │
│ - Autenticazione: OAuth2 Client Credentials         │
└──────────────────┬───────────────────────────────────┘
                   │
                   ▼ client_id (Foreign Key)
┌──────────────────────────────────────────────────────┐
│ Level 3: SURVEY (Owned by Client)                   │
│ - Tabella: surveys                                   │
│ - client_id → oauth_clients.id                      │
└──────────────────┬───────────────────────────────────┘
                   │
                   ▼ survey_id (Foreign Key)
┌──────────────────────────────────────────────────────┐
│ Level 4: CONTACTS (Contained in Survey)             │
│ - Tabella: contacts                                  │
│ - survey_id → surveys.id                            │
└──────────────────────────────────────────────────────┘
```

### Authorization Flow

**Chi può fare cosa:**
1. **User** crea **Clients** (setta owner_id/owner_type)
2. **Client** (per conto dello User) crea **Surveys**
3. **Client** (verificato dalla Policy) crea **Contacts** per i suoi Surveys
4. **Policy** verifica: `$survey->client_id === $client->id`

**Ownership transitiva:**
- Contact appartiene a Survey
- Survey appartiene a Client  
- Client appartiene a User
- **Quindi Contact appartiene transitivamente a User!**

## 📊 Database Schema

### surveys Table
```sql
CREATE TABLE surveys (
    id BIGINT PRIMARY KEY,
    name VARCHAR(255),
    description TEXT,
    client_id UUID NOT NULL,           -- ✅ Client È L'OWNER
    status VARCHAR(255),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES oauth_clients(id)
);
```

**Nota Critica:**
- ❌ NON c'è `user_id`
- ✅ C'è `client_id` che punta direttamente a `oauth_clients`
- ✅ Il Client OAuth **È il proprietario**

### contacts Table
```sql
CREATE TABLE contacts (
    id BIGINT PRIMARY KEY,
    survey_id BIGINT NOT NULL,
    name VARCHAR(255),
    email VARCHAR(255),
    phone VARCHAR(50),
    data JSON,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (survey_id) REFERENCES surveys(id)
);
```

**Ownership Chain:**
```
Contact → belongs to → Survey → belongs to → Client
                                              └─> CLIENT È L'OWNER
```

## 🔐 Authentication Flow

### 1. Client ottiene Token

```bash
POST /oauth/token
{
  "grant_type": "client_credentials",
  "client_id": "abc-123",
  "client_secret": "secret"
}
```

**Risposta:**
```json
{
  "token_type": "Bearer",
  "expires_in": 31536000,
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

### 2. Client usa Token per API

```bash
POST /api/surveys/contacts
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
{
  "survey_id": 1,
  "contacts": [...]
}
```

### 3. Backend Identifica Client

```php
// Nel Controller
$client = Auth::guard('api')->client();  // ✅ CLIENT, non User!

// $client è l'istanza di oauth_clients
// $client->id è il proprietario delle risorse
```

## 🎯 Policy: Client = Owner

### SurveyPolicy

```php
class SurveyPolicy
{
    public function createContacts(?Client $client, Survey $survey): bool
    {
        if ($client === null) {
            return false;
        }

        // ✅ Il CLIENT può operare solo sulle SUE risorse
        return $survey->client_id == $client->id;
    }
}
```

**Logica:**
- `$survey->client_id` = ID del Client proprietario del Survey
- `$client->id` = ID del Client autenticato corrente
- **Match = autorizzato, altrimenti no**

### Flow Authorization

```
1. Client "abc-123" fa richiesta per Survey ID 5
2. Backend: Survey 5 appartiene a quale client?
3. Database: Survey 5 → client_id = "abc-123"
4. Backend: Client autenticato = "abc-123"
5. Policy: "abc-123" == "abc-123" ✅
6. Azione permessa!
```

**Scenario negato:**
```
1. Client "abc-123" fa richiesta per Survey ID 7
2. Database: Survey 7 → client_id = "xyz-789"
3. Backend: Client autenticato = "abc-123"
4. Policy: "abc-123" == "xyz-789" ❌
5. 403 Forbidden!
```

## 💻 Implementazione

### Model Survey

```php
class Survey extends Model
{
    protected $fillable = ['name', 'description', 'client_id', 'status'];

    /**
     * Survey appartiene a un Client (OWNER)
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);  // ✅ Client È L'OWNER
    }

    /**
     * Survey ha molti contacts
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}
```

### Controller

```php
class SurveyController extends Controller
{
    public function createContacts(CreateContactsRequest $request): JsonResponse
    {
        // 1. Identifica il CLIENT autenticato (NON user!)
        $client = Auth::guard('api')->client();

        if ($client === null) {
            return response()->json(['error' => 'Client non autenticato'], 401);
        }

        // 2. Trova il Survey richiesto
        $survey = Survey::findOrFail($request->validated()['survey_id']);

        // 3. Policy Check: IL CLIENT può operare su QUESTO survey?
        if (! Gate::forUser($client)->allows('createContacts', $survey)) {
            return response()->json([
                'error' => 'Non hai il permesso',
                'your_client_id' => $client->id,      // ✅ Chi sei
                'survey_owner_id' => $survey->client_id,  // ✅ Chi possiede il survey
            ], 403);
        }

        // 4. Operazione autorizzata
        $contacts = $this->createContacts->execute($survey, $contactsData);

        return response()->json(['contacts_created' => $contacts->count()], 201);
    }
}
```

## 🔍 Query & Ownership

### Trovare tutti i Survey di un Client

```php
// Client autenticato
$client = Auth::guard('api')->client();

// ✅ Tutti I MIEI survey
$mySurveys = Survey::where('client_id', $client->id)->get();

// ✅ O tramite relazione (se definita in Client model)
$mySurveys = $client->surveys;
```

### Verificare Ownership

```php
// ✅ Questo survey è MIO?
$isMine = $survey->client_id === $client->id;

// ✅ O tramite Policy
$canUpdate = Gate::forUser($client)->allows('update', $survey);
```

### Eager Loading con Owner

```php
// ✅ Carica surveys con il loro client-owner
$surveys = Survey::with('client')->get();

foreach ($surveys as $survey) {
    echo "Survey {$survey->name} owned by Client {$survey->client->name}\n";
}
```

## 🎓 Terminologia Corretta

### ❌ Terminologia SBAGLIATA

```php
// ❌ NO "user"
$user = Auth::user();
$survey->user_id;

// ❌ NO "getUserSurveys()"
public function getUserSurveys();

// ❌ NO "owned by user"
"This survey is owned by user"
```

### ✅ Terminologia CORRETTA

```php
// ✅ SI "client"
$client = Auth::guard('api')->client();
$survey->client_id;

// ✅ SI "getClientSurveys()"
public function getClientSurveys();

// ✅ SI "owned by client"
"This survey is owned by client"
```

## 📝 Documentazione Codice

### PHPDoc Corretto

```php
/**
 * Create contacts for a survey.
 * 
 * ✅ Verifies that the authenticated CLIENT owns the survey.
 * ❌ NOT: "Verifies that the authenticated user owns the survey"
 * 
 * @param CreateContactsRequest $request
 * @return JsonResponse
 */
public function createContacts(CreateContactsRequest $request): JsonResponse
{
    $client = Auth::guard('api')->client();  // ✅ CLIENT, not user
    
    // Client è l'owner...
}
```

## 🔄 Confronto con User-Based

| Aspetto | User-Based | Client-Based (M2M) |
|---------|------------|---------------------|
| **Autenticazione** | Session/Cookie | OAuth2 Token |
| **Entity proprietaria** | User (persona) | Client (applicazione) |
| **Foreign Key** | `user_id` | `client_id` |
| **Guard** | `Auth::user()` | `Auth::guard('api')->client()` |
| **Policy parameter** | `User $user` | `Client $client` |
| **Uso tipico** | Web apps con login | API M2M, microservizi |

## 🎯 Casi d'Uso

### Quando usare Client-as-Owner (M2M)

✅ **Appropriato per:**
- Microservizi che comunicano tra loro
- API per applicazioni esterne
- Servizi backend automatizzati
- Integrazioni B2B
- IoT devices
- Mobile apps (come entità, non come utente finale)

❌ **NON appropriato per:**
- Web apps tradizionali con login utente
- Dashboard con utenti umani individuali
- Sistemi dove serve tracciabilità utente finale

## 💡 Best Practices

### 1. Consistenza Terminologia

```php
// ✅ SEMPRE riferirsi a "client" non "user"
$client = Auth::guard('api')->client();
$survey->client_id;
$client->surveys;
```

### 2. Policy Esplicite

```php
// ✅ Policy che verifica ownership del CLIENT
public function update(?Client $client, Survey $survey): bool
{
    return $survey->client_id == $client->id;
}
```

### 3. Response Messages Chiare

```json
{
  "error": "Non hai il permesso di operare su questo survey",
  "your_client_id": "abc-123",
  "survey_owner_id": "xyz-789",
  "reason": "Il survey appartiene a un altro client"
}
```

### 4. Logging & Audit

```php
Log::info('Survey operation', [
    'action' => 'create_contacts',
    'survey_id' => $survey->id,
    'client_id' => $client->id,         // ✅ CLIENT è l'owner
    'client_name' => $client->name,
    'contacts_created' => $count,
]);
```

## 📚 Riferimenti

- [OAuth 2.0 Client Credentials](https://oauth.net/2/grant-types/client-credentials/)
- [Laravel Passport Client Credentials](https://laravel.com/docs/12.x/passport#client-credentials-grant-tokens)
- [Laravel Policies](https://laravel.com/docs/12.x/authorization#creating-policies)
- [`docs/client-owner-relationship.md`](./client-owner-relationship.md) - Relazione polimorfica owner

## ✅ Checklist Implementazione

- [ ] Database: `client_id` come foreign key (NON `user_id`)
- [ ] Models: `belongsTo(Client::class)` (NON `belongsTo(User::class)`)
- [ ] Controllers: `Auth::guard('api')->client()` (NON `Auth::user()`)
- [ ] Policies: Parameter `Client $client` (NON `User $user`)
- [ ] Terminologia: "client" ovunque (NON "user")
- [ ] Docs: Chiarire che Client È l'Owner

---

**Ricorda:** Nel contesto M2M con Client Credentials, **Client = Owner**. Non c'è un "user" nel mezzo! 🎯

