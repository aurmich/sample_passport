# Tabella oauth_clients - Laravel Passport

## Panoramica

La tabella `oauth_clients` è il cuore dell'autenticazione OAuth2 in Laravel Passport. Ogni riga rappresenta un'applicazione client che può richiedere access token per accedere alle API protette.

## Struttura Tabella

### Schema Completo

```php
Schema::create('oauth_clients', function (Blueprint $table) {
    $table->uuid('id')->primary();                    // UUID univoco client
    $table->nullableMorphs('owner');                  // owner_type, owner_id
    $table->string('name');                           // Nome client
    $table->string('secret')->nullable();             // Secret per autenticazione
    $table->string('provider')->nullable();           // Provider utenti (es: 'users')
    $table->text('redirect_uris');                    // URI redirect (JSON)
    $table->text('grant_types');                      // Grant types supportati (JSON)
    $table->boolean('revoked');                       // Client revocato?
    $table->timestamps();                             // created_at, updated_at
});
```

## Colonne Dettagliate

### 1. `id` (UUID Primary Key)

**Tipo**: `uuid` (stringa UUID)
**Nullable**: No
**Uso**: Identificatore univoco del client OAuth2

```php
// Esempio
"0199ba79-ae9f-7109-b35c-02e071b3180d"
```

**Quando viene generato**:
- Automaticamente alla creazione del client
- Usato in tutte le richieste OAuth2 come `client_id`

**Esempio richiesta token**:
```bash
curl -X POST http://127.0.0.1:8000/oauth/token \
  -d "grant_type=client_credentials" \
  -d "client_id=0199ba79-ae9f-7109-b35c-02e071b3180d" \
  -d "client_secret=xxx"
```

---

### 2. `owner_type` e `owner_id` (Polymorphic Relationship)

**Tipo**: `nullableMorphs` (crea due colonne)
**Nullable**: Sì
**Uso**: Associa il client a un "proprietario" (es: User)

**Quando è NULL**:
- Client di sistema (personal access, password grant)
- Client machine-to-machine senza proprietario

**Quando è valorizzato**:
```php
owner_type: "App\Models\User"
owner_id: 1
```

**Caso d'uso**:
```php
// Client creato da un utente specifico
$user = User::find(1);
$client = $user->clients()->create([
    'name' => 'My Mobile App',
    'redirect_uris' => ['http://localhost:3000/callback'],
]);

// Risultato:
// owner_type = "App\Models\User"
// owner_id = 1
```

**Relazione Eloquent**:
```php
// Nel model Laravel\Passport\Client (già disponibile)
public function owner(): MorphTo
{
    return $this->morphTo();
}

// Uso - recuperare l'owner del client
$client = Client::find('xxx-uuid-xxx');
$owner = $client->owner; // Restituisce l'istanza User o null

if ($owner) {
    echo "Client di: " . $owner->name;
    echo "Email: " . $owner->email;
}

// Verificare se il client ha un owner
if ($client->owner_id !== null) {
    // Client associato a un utente
} else {
    // Client di sistema senza owner
}
```

**Esempi di utilizzo nelle API**:
```php
// In routes/api.php - mostrare info client + owner
Route::middleware('client')->get('/info', function (Request $request) {
    $client = Auth::guard('api')->client();

    return [
        'client' => $client->only(['id', 'name']),
        'owner' => $client->owner ? [
            'id' => $client->owner->id,
            'name' => $client->owner->name,
            'email' => $client->owner->email,
        ] : null,
    ];
});
```

**Creare client con owner**:
```php
use App\Models\User;
use Laravel\Passport\ClientRepository;

$user = User::find(1);
$clientRepository = app(ClientRepository::class);

// Metodo 1: tramite ClientRepository
$client = $clientRepository->create(
    userId: $user->id,
    name: 'My Mobile App',
    redirect: 'http://localhost:3000/callback',
    personalAccess: false,
    password: false,
    confidential: true
);

// Metodo 2: creazione manuale
$client = Client::create([
    'owner_type' => User::class,
    'owner_id' => $user->id,
    'name' => 'My Custom Client',
    'secret' => Str::random(100),
    'provider' => 'users',
    'redirect_uris' => ['http://localhost/callback'],
    'grant_types' => ['client_credentials'],
    'revoked' => false,
]);

// Verifica
echo "Client creato per: " . $client->owner->name; // "Mario Rossi"
```

---

### 3. `name`

**Tipo**: `string`
**Nullable**: No
**Uso**: Nome human-readable del client

**Esempi**:
```
"Laravel Personal Access Client"
"Mobile App iOS"
"Web Dashboard"
"Third-party Integration"
```

**Visibilità**:
- Mostrato all'utente durante authorization
- Usato nei log e audit trails
- Visibile in `php artisan passport:client`

---

### 4. `secret`

**Tipo**: `string`
**Nullable**: Sì
**Uso**: Segreto per autenticare il client (come una password)

**Quando è NULL**:
- **Personal Access Token** clients (no secret needed)
- Alcuni grant types non richiedono secret

**Quando è valorizzato**:
- **Client Credentials Grant**
- **Authorization Code Grant**
- **Password Grant**

**Caratteristiche**:
- Generato automaticamente (100 caratteri random)
- **NON hashato** (stored in plain text)
- Deve essere mantenuto segreto
- Trasmesso solo via HTTPS

**Esempio**:
```php
// Generazione automatica
$secret = Str::random(100);

// Esempio valore
"FzKvHJT8YhGpN2dR9sQ3vL4mX6wC7bA1eZ5jK0iU..."
```

**Uso in richieste**:
```bash
# Client Credentials
curl -X POST /oauth/token \
  -d "grant_type=client_credentials" \
  -d "client_id=xxx" \
  -d "client_secret=FzKvHJT8YhGpN2dR9sQ3vL4mX6wC7bA1eZ5jK0iU..."
```

⚠️ **Security Warning**: Il secret è stored in chiaro! Proteggi l'accesso al database.

---

### 5. `provider`

**Tipo**: `string`
**Nullable**: Sì
**Uso**: Nome del provider di autenticazione utenti

**Valori Comuni**:
```php
"users"          // Default (tabella users)
"admins"         // Tabella separata admin
"customers"      // Multi-tenant
null             // Client-only (no user provider)
```

**Configurazione** (`config/auth.php`):
```php
'providers' => [
    'users' => [
        'driver' => 'eloquent',
        'model' => App\Models\User::class,
    ],
],
```

**Quando è NULL**:
- **Client Credentials Grant** (machine-to-machine, no user)
- Personal access tokens senza user context

**Quando è valorizzato**:
- **Password Grant**: quale tabella verificare username/password
- **Authorization Code**: quale model User usare

**Esempio uso**:
```php
// Client per password grant con tabella users
'provider' => 'users'

// Client per admin-only access
'provider' => 'admins'
```

---

### 6. `redirect_uris`

**Tipo**: `text` (JSON encoded)
**Nullable**: No
**Uso**: Lista URI dove redirect dopo authorization

**Formato Storage**:
```json
[
    "http://localhost:3000/callback",
    "https://app.example.com/auth/callback",
    "myapp://oauth/callback"
]
```

**In PHP**:
```php
// Lettura (automatica via cast)
$client->redirect_uris; // array

// Scrittura
$client->redirect_uris = [
    'http://localhost/callback',
    'https://prod.app/callback',
];
$client->save();
```

**Quando è vuoto** `[]`:
- **Client Credentials Grant** (no redirect needed)
- **Password Grant** (no redirect needed)
- **Personal Access Tokens**

**Quando è valorizzato**:
- **Authorization Code Grant** (required!)
- **Implicit Grant**

**Validazione OAuth2**:
```php
// Durante authorization, il redirect_uri nella richiesta
// DEVE matchare esattamente uno degli URI in questo array

// Richiesta
GET /oauth/authorize?
    client_id=xxx&
    redirect_uri=http://localhost:3000/callback&  // DEVE essere nella lista!
    response_type=code

// Se non matcha → errore "invalid redirect_uri"
```

**Best Practices**:
```php
// ✅ Sviluppo
['http://localhost:3000/callback']

// ✅ Produzione
['https://app.example.com/auth/callback']

// ✅ Mobile app (custom URL scheme)
['myapp://oauth/callback']

// ❌ MAI usare wildcard
['http://localhost:*']  // Non supportato!
```

---

### 7. `grant_types`

**Tipo**: `text` (JSON encoded)
**Nullable**: No
**Uso**: Lista grant types OAuth2 supportati dal client

**Formato Storage**:
```json
[
    "client_credentials",
    "authorization_code",
    "password",
    "refresh_token"
]
```

**Grant Types Disponibili**:

| Grant Type | Descrizione | Uso |
|------------|-------------|-----|
| `authorization_code` | Authorization Code Flow | App web server-side |
| `client_credentials` | Client Credentials | Machine-to-machine, API-to-API |
| `password` | Password Grant | First-party apps trusted |
| `refresh_token` | Refresh Token | Rinnovo access token |
| `personal_access` | Personal Access Token | Token personali utente |
| `implicit` | Implicit Grant | ⚠️ Deprecated (legacy SPA) |

**Esempi Configurazione**:

```php
// 1. Client Credentials (M2M)
'grant_types' => ['client_credentials']

// 2. Authorization Code (Web App)
'grant_types' => ['authorization_code', 'refresh_token']

// 3. Password Grant (Trusted App)
'grant_types' => ['password', 'refresh_token']

// 4. Personal Access
'grant_types' => ['personal_access']

// 5. Multi-grant (flessibile)
'grant_types' => [
    'authorization_code',
    'client_credentials',
    'refresh_token'
]
```

**Validazione**:
```php
// Laravel Passport verifica che il grant_type nella richiesta
// sia presente nell'array grant_types del client

// Esempio richiesta
POST /oauth/token
  grant_type=client_credentials  // DEVE essere in grant_types!
  client_id=xxx
  client_secret=xxx

// Se non presente → errore "unsupported_grant_type"
```

**Creazione Client**:
```bash
# Client Credentials
php artisan passport:client --client

# Authorization Code
php artisan passport:client

# Password Grant
php artisan passport:client --password

# Personal Access
php artisan passport:client --personal
```

---

### 8. `revoked`

**Tipo**: `boolean`
**Nullable**: No
**Default**: `false`
**Uso**: Disabilita il client senza cancellarlo

**Valori**:
```php
false  // Client attivo (default)
true   // Client revocato (disabilitato)
```

**Quando impostare a `true`**:
- Client compromesso (secret leaked)
- App deprecata
- Violazione termini servizio
- Disabilitazione temporanea

**Effetto della revoca**:
```php
if ($client->revoked) {
    // ❌ Non può richiedere nuovi token
    // ❌ Token esistenti potrebbero essere invalidati
    // ✅ Dati client conservati per audit
}
```

**Come revocare**:
```php
// Via Eloquent
$client = Client::find($clientId);
$client->revoked = true;
$client->save();

// Via query builder
Client::where('id', $clientId)->update(['revoked' => true]);
```

**Check in requests**:
```php
// Laravel Passport verifica automaticamente
if ($client->revoked) {
    throw OAuthServerException::invalidClient();
}
```

**Differenza con eliminazione**:
```php
// ❌ Delete - perde history
$client->delete();

// ✅ Revoke - mantiene audit trail
$client->revoked = true;
$client->save();
```

---

### 9. `created_at` e `updated_at`

**Tipo**: `timestamp`
**Nullable**: No
**Uso**: Audit trail e tracking

**Gestione Automatica**:
```php
// created_at: impostato alla creazione
// updated_at: aggiornato ad ogni save()
```

**Uso**:
```php
// Trova client vecchi
$oldClients = Client::where('created_at', '<', now()->subYear())->get();

// Ultima modifica
$lastUpdated = $client->updated_at->diffForHumans(); // "2 hours ago"
```

---

## Esempi Completi per Grant Type

### 1. Client Credentials (Machine-to-Machine)

```php
[
    'id' => '0199ba89-7437-709b-9c00-aa86a6c6e592',
    'owner_type' => null,                    // Nessun owner
    'owner_id' => null,
    'name' => 'Background Service',
    'secret' => 'xxxSecretxxx',              // Required
    'provider' => null,                      // No user provider
    'redirect_uris' => [],                   // Non necessario
    'grant_types' => ['client_credentials'], // Solo questo grant
    'revoked' => false,
]
```

**Uso**:
```bash
curl -X POST /oauth/token \
  -d "grant_type=client_credentials" \
  -d "client_id=0199ba89-7437-709b-9c00-aa86a6c6e592" \
  -d "client_secret=xxxSecretxxx"
```

---

### 2. Authorization Code (Web App)

```php
[
    'id' => '0199ba89-1234-5678-abcd-aa86a6c6e123',
    'owner_type' => 'App\Models\User',       // Creato da user
    'owner_id' => 1,
    'name' => 'My Web App',
    'secret' => 'yyySecretyyy',              // Required
    'provider' => 'users',                   // Usa tabella users
    'redirect_uris' => [
        'http://localhost:3000/callback',
        'https://app.example.com/callback',
    ],
    'grant_types' => [
        'authorization_code',
        'refresh_token',
    ],
    'revoked' => false,
]
```

**Flusso**:
```bash
# Step 1: Authorization
GET /oauth/authorize?
    client_id=0199ba89-1234-5678-abcd-aa86a6c6e123&
    redirect_uri=http://localhost:3000/callback&
    response_type=code

# Step 2: Exchange code for token
POST /oauth/token
    grant_type=authorization_code&
    client_id=0199ba89-1234-5678-abcd-aa86a6c6e123&
    client_secret=yyySecretyyy&
    code=AUTH_CODE_FROM_STEP1&
    redirect_uri=http://localhost:3000/callback
```

---

### 3. Password Grant (Trusted First-Party App)

```php
[
    'id' => '0199ba89-9999-8888-7777-aa86a6c6e999',
    'owner_type' => null,
    'owner_id' => null,
    'name' => 'Official Mobile App',
    'secret' => 'zzzSecretzzz',              // Required
    'provider' => 'users',                   // Check credentials qui
    'redirect_uris' => [],
    'grant_types' => [
        'password',
        'refresh_token',
    ],
    'revoked' => false,
]
```

**Uso**:
```bash
POST /oauth/token
    grant_type=password&
    client_id=0199ba89-9999-8888-7777-aa86a6c6e999&
    client_secret=zzzSecretzzz&
    username=user@example.com&
    password=user_password&
    scope=*
```

---

### 4. Personal Access Token

```php
[
    'id' => '0199ba79-ae9f-7109-b35c-02e071b3180d',
    'owner_type' => null,
    'owner_id' => null,
    'name' => 'Laravel Personal Access Client',
    'secret' => null,                        // No secret!
    'provider' => 'users',
    'redirect_uris' => [],
    'grant_types' => ['personal_access'],
    'revoked' => false,
]
```

**Uso**:
```php
// Via codice
$user = User::find(1);
$token = $user->createToken('My Token')->accessToken;
```

---

## Query Utili

### Trova Client per Grant Type

```php
// Tutti i client credentials
$m2mClients = Client::whereJsonContains('grant_types', 'client_credentials')->get();

// Tutti i client web (authorization code)
$webClients = Client::whereJsonContains('grant_types', 'authorization_code')->get();
```

### Trova Client di un User

```php
// Metodo 1: Query diretta
$userClients = Client::where('owner_type', User::class)
    ->where('owner_id', $userId)
    ->get();

// Metodo 2: Eager loading con owner
$clientsWithOwners = Client::with('owner')
    ->where('owner_type', User::class)
    ->where('owner_id', $userId)
    ->get();

foreach ($clientsWithOwners as $client) {
    echo "Client: {$client->name}\n";
    echo "Owner: {$client->owner->name}\n"; // No N+1 query!
}

// Metodo 3: Filtrare client con owner
$clientsWithOwner = Client::whereNotNull('owner_id')->get();
$clientsWithoutOwner = Client::whereNull('owner_id')->get();
```

### Client Attivi

```php
$activeClients = Client::where('revoked', false)->get();
```

### Client Recenti

```php
$recentClients = Client::where('created_at', '>', now()->subDays(30))->get();
```

---

## Best Practices

### Security

1. **Proteggi i Secret**:
   ```php
   // ❌ Mai in version control
   // ❌ Mai in logs
   // ✅ Solo HTTPS in produzione
   // ✅ Ruota periodicamente
   ```

2. **Valida Redirect URIs**:
   ```php
   // ✅ URL esatti
   ['https://app.example.com/callback']

   // ❌ Wildcard (non supportato)
   ['https://*.example.com/callback']
   ```

3. **Revoca invece di Delete**:
   ```php
   $client->revoked = true; // ✅ Mantieni audit trail
   $client->delete();       // ❌ Perdi history
   ```

### Performance

1. **Indexing** (già gestito da Passport):
   - Primary key su `id`
   - Index su `owner_type`, `owner_id`

2. **Caching**:
   ```php
   $client = Cache::remember("client.{$id}", 3600, fn() =>
       Client::find($id)
   );
   ```

---

## Esempi Pratici: Client con Owner nelle API

### Esempio 1: Route che mostra client e owner

```php
// routes/api.php
Route::middleware('client')->get('/client-info', function (Request $request) {
    $client = Auth::guard('api')->client();

    // Eager load owner per evitare N+1
    $client->load('owner');

    $response = [
        'client_id' => $client->id,
        'client_name' => $client->name,
        'client_created_at' => $client->created_at,
    ];

    // Aggiungi info owner se presente
    if ($client->owner) {
        $response['owner'] = [
            'id' => $client->owner->id,
            'name' => $client->owner->name,
            'email' => $client->owner->email,
        ];
    } else {
        $response['owner'] = null;
        $response['note'] = 'System client without owner';
    }

    return $response;
});
```

### Esempio 2: Script PHP per test OAuth con owner info

```php
// extras/get_token.php - versione con info client e owner
$token = getOAuthToken($clientId, $clientSecret);

// Usa il token per ottenere info client
$clientInfo = getClientInfo($token);

echo "✅ Token ottenuto con successo\n";
echo "Access Token: {$token}\n\n";
echo "📋 Client Info:\n";
echo "  - ID: {$clientInfo['client_id']}\n";
echo "  - Name: {$clientInfo['client_name']}\n";

if ($clientInfo['owner']) {
    echo "\n👤 Owner Info:\n";
    echo "  - Name: {$clientInfo['owner']['name']}\n";
    echo "  - Email: {$clientInfo['owner']['email']}\n";
} else {
    echo "\n⚙️  System client (no owner)\n";
}

function getClientInfo(string $token): array
{
    $ch = curl_init('http://127.0.0.1:8000/api/client-info');
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            "Authorization: Bearer {$token}",
        ],
    ]);

    $response = curl_exec($ch);
    curl_close($ch);

    return json_decode($response, true);
}
```

### Esempio 3: Test con Pest PHP - Client con Owner

```php
// tests/Feature/ClientOwnerTest.php
use App\Models\User;
use App\Models\Client;
use Laravel\Passport\Passport;

test('client with owner returns owner info', function () {
    // Crea un utente
    $user = User::factory()->create([
        'name' => 'Mario Rossi',
        'email' => 'mario@example.com',
    ]);

    // Crea client associato all'utente
    $client = Client::create([
        'owner_type' => User::class,
        'owner_id' => $user->id,
        'name' => 'Mario\'s App',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->getJson('/api/client-info');

    $response->assertOk()
        ->assertJson([
            'client_id' => $client->id,
            'client_name' => 'Mario\'s App',
            'owner' => [
                'id' => $user->id,
                'name' => 'Mario Rossi',
                'email' => 'mario@example.com',
            ],
        ]);
});

test('client without owner returns null owner', function () {
    // Crea client senza owner (system client)
    $client = Client::create([
        'name' => 'System Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    Passport::actingAsClient($client);

    $response = $this->getJson('/api/client-info');

    $response->assertOk()
        ->assertJson([
            'client_id' => $client->id,
            'client_name' => 'System Client',
            'owner' => null,
        ]);
});
```

### Esempio 4: Creazione Client con Owner da Command

```php
// app/Console/Commands/CreateClientForUser.php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Laravel\Passport\ClientRepository;

class CreateClientForUser extends Command
{
    protected $signature = 'client:create-for-user
                            {user_id : The ID of the user}
                            {name : The name of the client}';

    protected $description = 'Create OAuth client for a specific user';

    public function handle(ClientRepository $clients): int
    {
        $user = User::findOrFail($this->argument('user_id'));

        $client = $clients->create(
            userId: $user->id,
            name: $this->argument('name'),
            redirect: '',
            personalAccess: false,
            password: false,
            confidential: true
        );

        $this->info("✅ Client created successfully!");
        $this->info("Client ID: {$client->id}");
        $this->info("Client Secret: {$client->secret}");
        $this->info("Owner: {$user->name} ({$user->email})");

        return 0;
    }
}

// Uso:
// php artisan client:create-for-user 1 "Mario's Mobile App"
```

---

## Riferimenti

- **Passport Docs**: https://laravel.com/docs/12.x/passport
- **OAuth2 RFC**: https://www.rfc-editor.org/rfc/rfc6749
- **Grant Types**: https://oauth.net/2/grant-types/
- **Polymorphic Relations**: https://laravel.com/docs/12.x/eloquent-relationships#polymorphic-relationships
