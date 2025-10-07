# 🔗 Catena di Ownership: User → Client → Survey → Contacts

## 🎯 Architettura Reale del Sistema

### Ownership Chain Completa

```
User (tabella users)
  │ setta owner_id e owner_type nel Client
  │
  ▼
Client (tabella oauth_clients)
  │ owner_type = "App\Models\User"
  │ owner_id = {user.id}
  │
  ▼ crea Survey con client_id
  │
Survey (tabella surveys)
  │ client_id = {client.id}
  │
  ▼ contiene Contacts
  │
Contacts (tabella contacts)
  survey_id = {survey.id}
```

## 📊 Database Schema

### 1. users (Owner Finale)
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY,
    name VARCHAR(255),
    email VARCHAR(255),
    password VARCHAR(255),
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### 2. oauth_clients (Owned by User)
```sql
CREATE TABLE oauth_clients (
    id UUID PRIMARY KEY,
    owner_type VARCHAR(255),      -- "App\Models\User"
    owner_id BIGINT,               -- User.id che ha creato il Client
    name VARCHAR(255),
    secret VARCHAR(100),
    redirect_uris TEXT,
    grant_types TEXT,
    revoked BOOLEAN,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

**Relazione:**
- `owner_type` + `owner_id` = **Polymorphic relation** allo User
- **User setta** questi campi quando crea il Client
- Client **appartiene** allo User

### 3. surveys (Owned by Client)
```sql
CREATE TABLE surveys (
    id BIGINT PRIMARY KEY,
    name VARCHAR(255),
    description TEXT,
    client_id UUID NOT NULL,      -- Client.id che ha creato il Survey
    status VARCHAR(255),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES oauth_clients(id)
);
```

**Relazione:**
- `client_id` = **Foreign Key** al Client
- Client crea Survey **per conto** del suo owner (User)

### 4. contacts (Owned by Survey)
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

## 🏗️ Models Relationships

### User Model

```php
class User extends Authenticatable
{
    /**
     * User POSSIEDE molti Clients OAuth.
     * Setta owner_id e owner_type nel Client.
     */
    public function clients(): MorphMany
    {
        return $this->morphMany(Client::class, 'owner');
    }

    /**
     * User può accedere ai Survey tramite i suoi Clients.
     */
    public function surveys(): HasManyThrough
    {
        // User → Clients → Surveys
        // (ownership transitiva)
        return $this->hasManyThrough(
            Survey::class,   // Model finale
            Client::class,   // Model intermedio
            'owner_id',      // FK su oauth_clients che punta a users
            'client_id',     // FK su surveys che punta a oauth_clients
            'id',            // Local key su users
            'id'             // Local key su oauth_clients
        )->where('oauth_clients.owner_type', User::class);
    }
}
```

### Client Model

```php
class Client extends BaseClient
{
    /**
     * Client APPARTIENE a uno User (polymorphic).
     * owner_id e owner_type settati dallo User.
     */
    public function owner(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Client POSSIEDE molti Surveys.
     */
    public function surveys(): HasMany
    {
        return $this->hasMany(Survey::class);
    }
}
```

### Survey Model

```php
class Survey extends Model
{
    /**
     * Survey APPARTIENE a un Client.
     * Il Client agisce per conto del suo owner (User).
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    /**
     * Survey POSSIEDE molti Contacts.
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * Survey può risalire al suo owner finale (User) tramite Client.
     */
    public function owner(): User|null
    {
        return $this->client?->owner;
    }
}
```

### Contact Model

```php
class Contact extends Model
{
    /**
     * Contact APPARTIENE a un Survey.
     */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }
}
```

## 🔐 Authorization Flow

### Creazione Survey

```php
// 1. User crea un Client OAuth
$user = User::find(1);

$client = $user->clients()->create([
    'name' => 'My API Client',
    'secret' => Str::random(40),
    'grant_types' => ['client_credentials'],
]);

// Database:
// oauth_clients: id=abc-123, owner_type="App\Models\User", owner_id=1

// 2. Client ottiene token OAuth2
POST /oauth/token
{
  "grant_type": "client_credentials",
  "client_id": "abc-123",
  "client_secret": "..."
}

// 3. Client crea Survey (per conto dello User owner)
POST /api/surveys
Authorization: Bearer {token}
{
  "name": "Customer Survey"
}

// Backend crea:
// surveys: id=1, client_id="abc-123"

// Ownership transitiva:
// Survey 1 → Client abc-123 → User 1
```

### Verifica Permessi

```php
// Nel SurveyController
$client = Auth::guard('api')->client();  // Client autenticato

// Policy verifica che il Client possieda il Survey
if (!Gate::forUser($client)->allows('createContacts', $survey)) {
    // 403: Client non possiede questo survey
}

// Ma ricorda: il Client APPARTIENE a uno User!
$user = $client->owner;  // User finale che possiede tutto
```

## 🎯 Policy Corretta

### SurveyPolicy

```php
class SurveyPolicy
{
    /**
     * Client può operare sul Survey?
     * 
     * OWNERSHIP CHAIN:
     * User → possiede → Client → possiede → Survey
     * 
     * Verifica: $survey->client_id === $client->id
     * (Il Client autenticato possiede questo Survey)
     */
    public function createContacts(?Client $client, Survey $survey): bool
    {
        if ($client === null) {
            return false;
        }

        // ✅ CLIENT possiede questo survey?
        return $survey->client_id == $client->id;
    }
}
```

**Nota:**  
La Policy verifica il **Client**, ma il Client **appartiene a uno User** tramite `owner_id`/`owner_type`!

## 📈 Query Ownership Transitiva

### Trovare tutti i Survey di uno User

```php
// User autenticato nella web app
$user = Auth::user();

// Opzione 1: Via hasManyThrough (se definito)
$surveys = $user->surveys;

// Opzione 2: Via join
$surveys = Survey::join('oauth_clients', 'surveys.client_id', '=', 'oauth_clients.id')
    ->where('oauth_clients.owner_type', User::class)
    ->where('oauth_clients.owner_id', $user->id)
    ->select('surveys.*')
    ->get();

// Opzione 3: Via clients relationship
$surveys = $user->clients()->with('surveys')->get()
    ->pluck('surveys')
    ->flatten();
```

### Trovare l'Owner Finale di un Contact

```php
$contact = Contact::find(1);

// Risali la catena
$survey = $contact->survey;
$client = $survey->client;
$user = $client->owner;  // ✅ OWNER FINALE!

echo "Contact creato da Client '{$client->name}' per conto di User '{$user->name}'";
```

## 🎓 Esempio Completo

### Setup

```php
// 1. Crea User
$user = User::create([
    'name' => 'Mario Rossi',
    'email' => 'mario@example.com',
    'password' => bcrypt('password'),
]);

// 2. User crea Client OAuth
$client = $user->clients()->create([
    'name' => 'Mario API Client',
    'secret' => Str::random(40),
    'redirect_uris' => [],
    'grant_types' => ['client_credentials'],
    'revoked' => false,
]);

// Verifica ownership
echo "Client '{$client->name}' appartiene a '{$client->owner->name}'\n";
// Output: Client 'Mario API Client' appartiene a 'Mario Rossi'

// 3. Client crea Survey
$survey = $client->surveys()->create([
    'name' => 'Customer Satisfaction',
    'description' => 'Q1 2025',
    'status' => 'active',
]);

// Verifica ownership
echo "Survey '{$survey->name}' appartiene a Client '{$survey->client->name}'\n";
echo "Owner finale: '{$survey->client->owner->name}'\n";
// Output:
// Survey 'Customer Satisfaction' appartiene a Client 'Mario API Client'
// Owner finale: 'Mario Rossi'

// 4. Crea Contacts via API
// Client usa token OAuth2 per creare contatti
// Policy verifica: $survey->client_id === $client->id
// Ma il Client appartiene a Mario!
```

## 💡 Implicazioni per Policy

### Policy Attuale (Corretta!)

```php
public function createContacts(?Client $client, Survey $survey): bool
{
    // ✅ Verifica DIRETTA: Client possiede Survey?
    return $survey->client_id == $client->id;
}
```

**È corretta perché:**
- L'autenticazione è a livello **Client** (OAuth2 token)
- La Policy verifica il **Client diretto**
- L'ownership transitiva (User → Client) è implicita

### Se Volessi Verificare anche lo User

```php
public function createContacts(?Client $client, Survey $survey, ?User $user = null): bool
{
    // Verifica 1: Client possiede il Survey
    if ($survey->client_id !== $client->id) {
        return false;
    }

    // Verifica 2 (opzionale): User possiede il Client
    if ($user !== null && $client->owner_id !== $user->id) {
        return false;
    }

    return true;
}
```

**Ma NON è necessario** perché il Client è già autenticato con le sue credenziali!

## 🔍 Debugging Ownership

### Comando Tinker

```php
php artisan tinker

// Trova un Contact
$contact = Contact::find(1);

// Risali la catena
$survey = $contact->survey;
$client = $survey->client;
$user = $client->owner;

echo "Contact ID: {$contact->id}\n";
echo "  └─> Survey: {$survey->name} (ID: {$survey->id})\n";
echo "       └─> Client: {$client->name} (ID: {$client->id})\n";
echo "            └─> User: {$user->name} (ID: {$user->id})\n";

// Output:
// Contact ID: 1
//   └─> Survey: Customer Survey (ID: 1)
//        └─> Client: My API Client (ID: abc-123)
//             └─> User: Mario Rossi (ID: 1)
```

## ✅ Conclusioni

### Ownership Chain Corretta

```
User {id: 1, name: "Mario Rossi"}
  ↓ setta owner_id=1, owner_type="App\Models\User"
Client {id: "abc-123", owner_id: 1, owner_type: "App\Models\User"}
  ↓ crea Survey con client_id
Survey {id: 1, client_id: "abc-123"}
  ↓ contiene Contacts
Contacts {survey_id: 1, ...}
```

### Policy Verifica

```php
// ✅ Policy corretta: verifica Client diretto
$survey->client_id == $client->id

// Il fatto che Client appartiene a User è implicito!
// User setta owner_id/owner_type quando crea il Client
```

### Terminologia Corretta

- ✅ **User** possiede **Client** (tramite owner_id/owner_type)
- ✅ **Client** possiede **Survey** (tramite client_id)
- ✅ **Survey** contiene **Contacts** (tramite survey_id)
- ✅ **Owner finale** = User (ma autenticazione è a livello Client)

---

**Documentazione aggiornata per riflettere la catena corretta User → Client → Survey → Contacts**


