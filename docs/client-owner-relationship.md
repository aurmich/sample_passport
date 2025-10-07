# Client-Owner Relationship in Laravel Passport

## Panoramica

In Laravel Passport, la tabella `oauth_clients` supporta una relazione polimorfica `owner` che consente di associare un client OAuth a un proprietario (tipicamente un `User`).

## Struttura Database

### Colonne Polymorphic

```php
Schema::create('oauth_clients', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->nullableMorphs('owner');  // Crea: owner_type, owner_id
    // ... altre colonne
});
```

Questo crea due colonne:
- **`owner_type`**: Classe del model proprietario (es: `App\Models\User`)
- **`owner_id`**: ID del proprietario (es: `1`)

### Quando owner è NULL

Per certi tipi di client, `owner_type` e `owner_id` possono essere NULL:

1. **Client Credentials Grant (Machine-to-Machine)**
   - Client di sistema senza proprietario umano
   - Servizi backend che comunicano tra loro

2. **Client di Sistema**
   - Personal Access Client
   - Password Grant Client (creati da artisan)

```php
[
    'id' => '0199ba89-7437-709b-9c00-aa86a6c6e592',
    'owner_type' => null,  // Nessun proprietario
    'owner_id' => null,
    'name' => 'Background Service',
    'grant_types' => ['client_credentials'],
]
```

### Quando owner è Valorizzato

Per client creati da utenti specifici:

1. **Authorization Code Grant**
   - Web app registrate da sviluppatori
   - Ogni sviluppatore ha i suoi client

2. **Third-Party Applications**
   - App esterne che richiedono accesso API
   - Tracciabilità: sapere chi ha creato il client

```php
[
    'id' => '0199ba89-1234-5678-abcd-aa86a6c6e123',
    'owner_type' => 'App\Models\User',  // Classe proprietario
    'owner_id' => 1,                     // ID utente
    'name' => 'My Mobile App',
    'grant_types' => ['authorization_code', 'refresh_token'],
]
```

## Implementazione nel Model

### 1. Relazione nel Model Client

```php
namespace App\Models;

use Laravel\Passport\Client as BaseClient;

class Client extends BaseClient
{
    /**
     * Get the owner of the client (polymorphic relationship)
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function owner()
    {
        return $this->morphTo();
    }
}
```

### 2. Relazione nel Model User

```php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /**
     * Get all OAuth clients owned by this user
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function clients()
    {
        return $this->morphMany(\App\Models\Client::class, 'owner');
    }
}
```

## Uso nelle API

### Mostrare Owner nelle Response

Quando si restituisce informazioni su un client via API, è utile includere anche il proprietario:

```php
Route::middleware('client')->get('/test', function (Request $request) {
    $client = Auth::guard('api')->client();

    return [
        'client' => [
            'id' => $client->id,
            'name' => $client->name,
            'owner' => $client->owner ? [
                'id' => $client->owner->id,
                'name' => $client->owner->name,
                'email' => $client->owner->email,
            ] : null,
        ],
    ];
});
```

### Output Esempi

**Client senza owner (Client Credentials)**:
```json
{
    "client": {
        "id": "0199ba89-7437-709b-9c00-aa86a6c6e592",
        "name": "Background Service",
        "owner": null
    }
}
```

**Client con owner (Web App)**:
```json
{
    "client": {
        "id": "0199ba89-1234-5678-abcd-aa86a6c6e123",
        "name": "My Mobile App",
        "owner": {
            "id": 1,
            "name": "Mario Rossi",
            "email": "mario@example.com"
        }
    }
}
```

## Creazione Client con Owner

### Via Eloquent

```php
// 1. Client senza owner (sistema)
$client = Client::create([
    'name' => 'System Service',
    'secret' => Str::random(100),
    'redirect_uris' => [],
    'grant_types' => ['client_credentials'],
    'revoked' => false,
]);

// 2. Client con owner specifico
$user = User::find(1);
$client = $user->clients()->create([
    'name' => 'My App',
    'secret' => Str::random(100),
    'redirect_uris' => ['https://app.example.com/callback'],
    'grant_types' => ['authorization_code', 'refresh_token'],
    'revoked' => false,
]);

// Risultato: owner_type = 'App\Models\User', owner_id = 1
```

### Via Artisan

```bash
# Client di sistema (owner = null)
php artisan passport:client --client

# Client per user specifico
php artisan passport:client --user=1
```

## Query Utili

### Trovare Client di un User

```php
// Via relationship
$userClients = $user->clients;

// Via query
$userClients = Client::where('owner_type', User::class)
    ->where('owner_id', $userId)
    ->get();
```

### Trovare Owner di un Client

```php
$client = Client::find($clientId);

if ($client->owner) {
    echo "Client owned by: " . $client->owner->name;
} else {
    echo "System client (no owner)";
}
```

### Eager Loading

```php
// Carica clients con owners
$clients = Client::with('owner')->get();

foreach ($clients as $client) {
    $ownerName = $client->owner?->name ?? 'System';
    echo "Client {$client->name} - Owner: {$ownerName}\n";
}
```

## Best Practices

### 1. Sempre Gestire NULL

L'owner può essere NULL, quindi usare sempre null-safe operator:

```php
// ✅ Corretto
$ownerName = $client->owner?->name ?? 'System';

// ❌ Errore se owner è null
$ownerName = $client->owner->name;
```

### 2. Eager Loading per Performance

```php
// ✅ Una query per client + una per owners
$clients = Client::with('owner')->get();

// ❌ N+1 query problem
$clients = Client::all();
foreach ($clients as $client) {
    $owner = $client->owner; // Query per ogni iterazione!
}
```

### 3. Validazione Owner Type

Se implementi endpoint per creare client:

```php
public function store(Request $request)
{
    $validated = $request->validate([
        'name' => 'required|string|max:255',
        'owner_type' => 'nullable|string|in:App\Models\User',
        'owner_id' => 'nullable|exists:users,id',
    ]);

    // Se owner_type è presente, owner_id è obbligatorio
    if ($validated['owner_type'] && !$validated['owner_id']) {
        return response()->json(['error' => 'owner_id required when owner_type is set'], 422);
    }

    // Creazione client...
}
```

### 4. Audit Trail

Usa l'owner per tracciare chi ha creato/modificato client:

```php
// Log chi ha creato il client
Log::info('Client created', [
    'client_id' => $client->id,
    'client_name' => $client->name,
    'owner_id' => $client->owner_id,
    'owner_type' => $client->owner_type,
    'created_by' => $client->owner?->email ?? 'system',
]);
```

## Testing

### Test con Owner

```php
test('client can have an owner', function () {
    $user = User::factory()->create([
        'name' => 'Test Owner',
        'email' => 'owner@test.com',
    ]);

    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['authorization_code'],
        'revoked' => false,
    ]);

    expect($client->owner)->toBeInstanceOf(User::class)
        ->and($client->owner->id)->toBe($user->id)
        ->and($client->owner->name)->toBe('Test Owner');
});
```

### Test senza Owner

```php
test('client can be system client without owner', function () {
    $client = Client::create([
        'name' => 'System Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    expect($client->owner)->toBeNull()
        ->and($client->owner_type)->toBeNull()
        ->and($client->owner_id)->toBeNull();
});
```

## Riferimenti

- [Laravel Eloquent Polymorphic Relationships](https://laravel.com/docs/12.x/eloquent-relationships#polymorphic-relationships)
- [Laravel Passport Documentation](https://laravel.com/docs/12.x/passport)
- [OAuth 2.0 Client Types](https://www.rfc-editor.org/rfc/rfc6749#section-2.1)
