# 🔗 Architettura Ownership Chain - CORRETTA

## ✅ Ownership Chain a 4 Livelli

```
┌─────────────────────────────────────────────┐
│  LEVEL 1: USER (Owner Finale)              │
│  - Tabella: users                           │
│  - Setta: owner_id, owner_type nel Client   │
└──────────────┬──────────────────────────────┘
               │
               │ owner_id, owner_type
               │ (polymorphic relation)
               ▼
┌─────────────────────────────────────────────┐
│  LEVEL 2: CLIENT (OAuth)                    │
│  - Tabella: oauth_clients                   │
│  - Owned by: User (owner_id/owner_type)     │
│  - Owns: Surveys (client_id)                │
│  - Auth: OAuth2 Client Credentials          │
└──────────────┬──────────────────────────────┘
               │
               │ client_id
               │ (Foreign Key)
               ▼
┌─────────────────────────────────────────────┐
│  LEVEL 3: SURVEY                            │
│  - Tabella: surveys                         │
│  - Owned by: Client (client_id FK)          │
│  - Contains: Contacts (survey_id)           │
└──────────────┬──────────────────────────────┘
               │
               │ survey_id
               │ (Foreign Key)
               ▼
┌─────────────────────────────────────────────┐
│  LEVEL 4: CONTACT                           │
│  - Tabella: contacts                        │
│  - Contained in: Survey (survey_id FK)      │
└─────────────────────────────────────────────┘
```

## 🎯 Relazioni Eloquent

### User → Client (Polymorphic)

```php
// User Model
class User
{
    public function clients(): MorphMany
    {
        return $this->morphMany(Client::class, 'owner');
    }
}

// Client Model
class Client
{
    public function owner(): MorphTo
    {
        return $this->morphTo();  // Ritorna User
    }
}
```

**Database:**
```sql
oauth_clients:
  owner_type = "App\Models\User"
  owner_id = 1  (users.id)
```

### User → Survey (HasManyThrough)

```php
// User Model
class User
{
    public function surveys(): HasManyThrough
    {
        return $this->hasManyThrough(
            Survey::class,    // Model finale
            Client::class,    // Model intermedio
            'owner_id',       // FK su oauth_clients
            'client_id',      // FK su surveys
        )->where('oauth_clients.owner_type', User::class);
    }
}
```

**Ownership transitiva:** User → Clients → Surveys

### Client → Survey

```php
// Client Model
class Client
{
    public function surveys(): HasMany
    {
        return $this->hasMany(Survey::class);
    }
}

// Survey Model  
class Survey
{
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
    
    public function owner()  // Risale allo User
    {
        return $this->client?->owner;
    }
}
```

**Database:**
```sql
surveys:
  client_id = "abc-123"  (oauth_clients.id)
```

### Survey → Contact

```php
// Survey Model
class Survey
{
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }
}

// Contact Model
class Contact
{
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }
}
```

**Database:**
```sql
contacts:
  survey_id = 1  (surveys.id)
```

## 🔐 Authorization Flow Completo

### 1. Setup (User crea Client)

```php
// User crea un Client OAuth (setta owner_id/owner_type)
$user = User::create(['name' => 'Mario', 'email' => 'mario@example.com']);

$client = $user->clients()->create([
    'name' => 'Mario API Client',
    'secret' => Str::random(40),
    'grant_types' => ['client_credentials'],
]);

// Database:
// oauth_clients: id="abc-123", owner_type="App\Models\User", owner_id=1
```

### 2. Autenticazione (Client ottiene Token)

```bash
POST /oauth/token
{
  "grant_type": "client_credentials",
  "client_id": "abc-123",
  "client_secret": "..."
}

# Response:
{
  "access_token": "eyJ0eXAi...",
  "token_type": "Bearer",
  "expires_in": 31536000
}
```

### 3. Client crea Survey (per conto dello User)

```bash
POST /api/surveys
Authorization: Bearer eyJ0eXAi...
{
  "name": "Customer Satisfaction"
}

# Backend crea:
# surveys: id=1, client_id="abc-123"
```

**Ownership chain automatica:**
- Survey 1 → Client abc-123 → User 1 (Mario)
- Mario è l'owner finale!

### 4. Client crea Contacts (con Policy Check)

```bash
POST /api/surveys/contacts
Authorization: Bearer eyJ0eXAi...
{
  "survey_id": 1,
  "contacts": [...]
}
```

**Backend Flow:**
```php
// 1. Identifica Client autenticato
$client = Auth::guard('api')->client();  // Client abc-123

// 2. Trova Survey
$survey = Survey::find(1);  // Survey con client_id="abc-123"

// 3. Policy Check
$survey->client_id == $client->id  // "abc-123" == "abc-123" ✅

// 4. Autorizzato!
// Owner transitivo: Contact → Survey → Client → User (Mario)
```

## 🎯 Policy Verification

### SurveyPolicy

```php
public function createContacts(?Client $client, Survey $survey): bool
{
    // Verifica DIRETTA: Client possiede Survey?
    return $survey->client_id == $client->id;
}
```

**Cosa verifica:**
- ✅ Survey.client_id === Client.id (ownership diretta)
- ✅ Implicito: Client appartiene a User (owner_id/owner_type)
- ✅ Transitivo: User → Client → Survey

**Cosa NON verifica:**
- ❌ NON verifica direttamente lo User
- ❌ Perché autenticazione è a livello Client (OAuth2 token)

### Se Volessi Verificare lo User

```php
public function createContacts(Client $client, Survey $survey, User $user): bool
{
    // Check 1: Client possiede Survey
    if ($survey->client_id !== $client->id) {
        return false;
    }
    
    // Check 2: User possiede Client
    if ($client->owner_id !== $user->id) {
        return false;
    }
    
    return true;
}
```

**Ma NON è necessario** perché:
- Il Client è già autenticato con le sue credenziali
- Il Client agisce per conto del suo owner User

## 📊 Query Ownership

### Tutti i Survey di uno User

```php
// Opzione 1: Via hasManyThrough
$user = User::find(1);
$surveys = $user->surveys;  // ✅ Tutti i survey dei suoi clients

// Opzione 2: Via join
$surveys = Survey::join('oauth_clients', 'surveys.client_id', '=', 'oauth_clients.id')
    ->where('oauth_clients.owner_type', User::class)
    ->where('oauth_clients.owner_id', 1)
    ->select('surveys.*')
    ->get();
```

### Risalire l'Owner Finale

```php
$contact = Contact::find(1);

// Risali la catena
$survey = $contact->survey;
$client = $survey->client;
$user = $client->owner;  // ✅ OWNER FINALE!

// O direttamente dal Survey
$user = $survey->owner();  // ✅ Metodo helper
```

### Eager Loading Completo

```php
// Carica tutta la chain
$surveys = Survey::with('client.owner', 'contacts')->get();

foreach ($surveys as $survey) {
    echo "Survey: {$survey->name}\n";
    echo "  Client: {$survey->client->name}\n";
    echo "  Owner: {$survey->client->owner->name}\n";
    echo "  Contacts: {$survey->contacts->count()}\n";
}
```

## 🎓 Esempi Pratici

### Scenario Completo

```php
// 1. USER crea account
$mario = User::create([
    'name' => 'Mario Rossi',
    'email' => 'mario@example.com',
]);

// 2. USER crea CLIENT OAuth (setta owner_id/owner_type)
$apiClient = $mario->clients()->create([
    'name' => 'Mario API Client',
    'secret' => Str::random(40),
    'grant_types' => ['client_credentials'],
]);

// Database: owner_type="App\Models\User", owner_id=1

// 3. CLIENT crea SURVEY
$survey = $apiClient->surveys()->create([
    'name' => 'Customer Survey 2025',
    'status' => 'active',
]);

// 4. CLIENT crea CONTACTS (via API con OAuth2 token)
// Policy verifica: $survey->client_id === $apiClient->id ✅

// 5. Verifica ownership finale
echo $survey->owner()->name;  // "Mario Rossi"
```

## 📝 Response API con Ownership

```json
{
  "message": "Contatti creati con successo",
  "survey_id": 1,
  "client_id": "abc-123",
  "client_owner": "Mario Rossi",  // ✅ USER finale!
  "contacts_created": 3,
  "ownership_chain": {
    "level_1_user": "Mario Rossi",
    "level_2_client": "Mario API Client",
    "level_3_survey": "Customer Survey 2025",
    "level_4_contacts": 3
  }
}
```

## ✅ Conclusioni

### Ownership Chain Corretta

```
User (Mario Rossi)
  └─> Client (Mario API Client)
       └─> Survey (Customer Survey 2025)
            └─> Contacts (Mario, Luigi, Anna...)
```

### Chi Setta Cosa

| Campo | Settato da | Valore |
|-------|------------|--------|
| `oauth_clients.owner_id` | **User** | User.id |
| `oauth_clients.owner_type` | **User** | "App\Models\User" |
| `surveys.client_id` | **Client** | Client.id |
| `contacts.survey_id` | **Client** (via API) | Survey.id |

### Policy Check

- ✅ **Verifica**: Client possiede Survey (`$survey->client_id === $client->id`)
- ✅ **Implicito**: Client appartiene a User (owner_id/owner_type)
- ✅ **Transitivo**: User → Client → Survey → Contact

### Owner Finale

```php
$contact = Contact::find(1);
$finalOwner = $contact->survey->client->owner;  // ✅ User!

echo "Contact creato da: {$finalOwner->name}";
// "Contact creato da: Mario Rossi"
```

---

**Architettura Corretta:** User setta owner_id/owner_type → Client → Survey → Contacts 🎯


