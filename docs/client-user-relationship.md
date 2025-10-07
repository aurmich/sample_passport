# Relazione Client-User in Laravel Passport

## Panoramica

Laravel Passport supporta la relazione tra **OAuth Client** e **User** attraverso il polymorphic relationship `owner`. Questo permette di associare ogni client OAuth2 a un utente specifico dell'applicazione.

## Struttura Relazione

### Colonne Database

Nella tabella `oauth_clients`:

```php
$table->uuid('id')->primary();
$table->nullableMorphs('owner');  // Crea owner_type e owner_id
$table->string('name');
// ... altre colonne
```

Il `nullableMorphs('owner')` crea **due colonne**:
- `owner_type` - Tipo di model (es: `"App\Models\User"`)
- `owner_id` - ID del model proprietario (es: `1`)

### Model Relationship

Nel model `App\Models\Client` (estende `Laravel\Passport\Client`):

```php
namespace App\Models;

use Laravel\Passport\Client as PassportClient;

class Client extends PassportClient
{
    /**
     * Get the user that owns the client.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphTo
     */
    public function owner()
    {
        return $this->morphTo();
    }
}
```

Nel model `App\Models\User`:

```php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    /**
     * Get all clients owned by this user.
     *
     * @return \Illuminate\Database\Eloquent\Relations\MorphMany
     */
    public function clients()
    {
        return $this->morphMany(Client::class, 'owner');
    }
}
```

## Quando Usare la Relazione Client-User

### 1. Client CON User (owner_type + owner_id valorizzati)

**Casi d'uso**:
- ✅ **Authorization Code Grant** - Web app di terze parti create da utenti
- ✅ **Personal Access Tokens** - Token personali di un utente specifico
- ✅ **Client dashboard** - Permettere agli utenti di gestire le proprie app OAuth

**Esempio**:
```php
// User crea un client OAuth per la sua app
$user = User::find(1);

$client = $user->clients()->create([
    'name' => 'My Mobile App',
    'secret' => Str::random(40),
    'redirect_uris' => ['https://myapp.com/callback'],
    'grant_types' => ['authorization_code', 'refresh_token'],
    'revoked' => false,
]);

// Risultato in DB:
// owner_type = "App\Models\User"
// owner_id = 1
```

### 2. Client SENZA User (owner_type e owner_id NULL)

**Casi d'uso**:
- ✅ **Client Credentials Grant** - Machine-to-machine, servizi backend
- ✅ **Password Grant** - Client di sistema trusted
- ✅ **Admin clients** - Client gestiti dal sistema, non da utenti

**Esempio**:
```php
// Client di sistema per integrazione API
$client = Client::create([
    'name' => 'Background Service',
    'secret' => Str::random(40),
    'redirect_uris' => [],
    'grant_types' => ['client_credentials'],
    'revoked' => false,
    // owner_type e owner_id rimangono NULL
]);
```

## Esempi Pratici

### Creare Client con User Owner

```php
use App\Models\User;
use App\Models\Client;
use Illuminate\Support\Str;

// Metodo 1: Via User relationship
$user = User::find(1);
$client = $user->clients()->create([
    'name' => 'My App',
    'secret' => Str::random(40),
    'redirect_uris' => ['http://localhost:3000/callback'],
    'grant_types' => ['authorization_code', 'refresh_token'],
    'revoked' => false,
]);

// Metodo 2: Diretto con owner
$client = Client::create([
    'owner_type' => User::class,
    'owner_id' => 1,
    'name' => 'My App',
    'secret' => Str::random(40),
    'redirect_uris' => ['http://localhost:3000/callback'],
    'grant_types' => ['authorization_code', 'refresh_token'],
    'revoked' => false,
]);
```

### Accedere allo User dal Client

```php
// Eager loading
$client = Client::with('owner')->find($clientId);

if ($client->owner) {
    echo "Owner: {$client->owner->name} ({$client->owner->email})";
} else {
    echo "Client di sistema (nessun owner)";
}

// Lazy loading
$client = Client::find($clientId);
$owner = $client->owner; // Query solo quando necessario

// Check se ha owner
if ($client->owner_type && $client->owner_id) {
    // Ha un owner
    $user = $client->owner;
} else {
    // Client di sistema
}
```

### Ottenere tutti i Client di un User

```php
$user = User::find(1);

// Tutti i client
$clients = $user->clients;

// Solo client attivi
$activeClients = $user->clients()
    ->where('revoked', false)
    ->get();

// Client per grant type specifico
$webApps = $user->clients()
    ->whereJsonContains('grant_types', 'authorization_code')
    ->get();
```

### Mostrare Owner nelle API

```php
Route::middleware('client')->get('/api/permissions/check', function (Request $request) {
    $client = Auth::guard('api')->client();

    return [
        'client_id' => $client->id,
        'client_name' => $client->name,

        // Mostra owner se presente
        'owner' => $client->owner ? [
            'id' => $client->owner->id,
            'name' => $client->owner->name,
            'email' => $client->owner->email,
        ] : null,

        'roles' => $client->getRoleNames(),
        'permissions' => $client->getAllPermissions()->pluck('name'),
    ];
});
```

## Test con User Owner

### Unit Test

```php
use App\Models\User;
use App\Models\Client;

test('client has owner relationship', function () {
    $user = User::factory()->create([
        'name' => 'Test User',
        'email' => 'test@example.com',
    ]);

    $client = $user->clients()->create([
        'name' => 'Test Client',
        'secret' => 'secret',
        'redirect_uris' => [],
        'grant_types' => ['authorization_code'],
        'revoked' => false,
    ]);

    expect($client->owner)->not->toBeNull()
        ->and($client->owner_type)->toBe(User::class)
        ->and($client->owner_id)->toBe($user->id)
        ->and($client->owner->name)->toBe('Test User')
        ->and($client->owner->email)->toBe('test@example.com');
});

test('user can have multiple clients', function () {
    $user = User::factory()->create();

    $client1 = $user->clients()->create([
        'name' => 'App 1',
        'secret' => 'secret1',
        'redirect_uris' => [],
        'grant_types' => ['authorization_code'],
        'revoked' => false,
    ]);

    $client2 = $user->clients()->create([
        'name' => 'App 2',
        'secret' => 'secret2',
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    expect($user->clients)->toHaveCount(2)
        ->and($user->clients->pluck('name')->toArray())->toBe(['App 1', 'App 2']);
});

test('client without owner', function () {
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

## Script PHP per Test Reali

### Creazione Client con User

```php
<?php
// create_client_with_user.php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\User;
use App\Models\Client;
use Illuminate\Support\Str;

// 1. Crea o trova user
$user = User::firstOrCreate(
    ['email' => 'john@example.com'],
    [
        'name' => 'John Doe',
        'password' => bcrypt('password123'),
    ]
);

echo "User: {$user->name} ({$user->email})\n";

// 2. Crea client per questo user
$client = $user->clients()->create([
    'name' => 'John\'s Web App',
    'secret' => Str::random(40),
    'redirect_uris' => ['http://localhost:3000/callback'],
    'grant_types' => ['authorization_code', 'refresh_token'],
    'revoked' => false,
]);

echo "Client creato:\n";
echo "  ID: {$client->id}\n";
echo "  Name: {$client->name}\n";
echo "  Owner: {$client->owner->name}\n";
echo "  Owner Email: {$client->owner->email}\n";
```

### Mostrare Owner negli Scripts di Test

```php
// test_permissions.php - aggiunta owner info

// Dopo aver ottenuto il client dal database
use App\Models\Client;

$client = Client::with('owner')->find($clientId);

echo "Client: {$client->name}\n";
if ($client->owner) {
    echo "  Owner: {$client->owner->name} ({$client->owner->email})\n";
    echo "  Owner ID: {$client->owner->id}\n";
} else {
    echo "  Owner: [System Client - No User]\n";
}
```

## Query Utili

### Trova Client per User

```php
// Via relationship
$user = User::find(1);
$clients = $user->clients;

// Via query builder
$clients = Client::where('owner_type', User::class)
    ->where('owner_id', 1)
    ->get();
```

### Conta Client per User

```php
$user = User::withCount('clients')->find(1);
echo "User ha {$user->clients_count} client";
```

### Client senza Owner

```php
$systemClients = Client::whereNull('owner_type')
    ->whereNull('owner_id')
    ->get();
```

### Client con Owner

```php
$userClients = Client::whereNotNull('owner_type')
    ->whereNotNull('owner_id')
    ->with('owner')
    ->get();
```

## Best Practices

### 1. Eager Loading per Performance

```php
// ❌ N+1 query problem
$clients = Client::all();
foreach ($clients as $client) {
    echo $client->owner?->name; // Query per ogni client
}

// ✅ Eager loading
$clients = Client::with('owner')->get();
foreach ($clients as $client) {
    echo $client->owner?->name; // Una query totale
}
```

### 2. Check Owner Prima di Accedere

```php
// ✅ Safe access
if ($client->owner) {
    $ownerName = $client->owner->name;
} else {
    $ownerName = 'System';
}

// ✅ Null coalescing
$ownerName = $client->owner?->name ?? 'System';
```

### 3. Soft Delete Users

Se usi soft deletes su User:

```php
// Nel model Client
public function owner()
{
    return $this->morphTo()->withTrashed(); // Include soft deleted users
}
```

### 4. Validazione Owner Type

```php
// Assicurati che owner_type sia User
$client->owner_type === User::class
$client->owner instanceof User
```

## Security Considerations

### 1. Autorizzazione Gestione Client

```php
// Policy: solo l'owner può modificare il client
Gate::define('update-client', function (User $user, Client $client) {
    return $client->owner_id === $user->id;
});

// Uso
if (Gate::allows('update-client', $client)) {
    // Update client
}
```

### 2. Isolamento Tenant

```php
// Ogni user vede solo i propri client
Route::get('/my-clients', function (Request $request) {
    return $request->user()->clients;
});
```

### 3. Audit Trail

```php
// Log chi ha creato il client
$client = Client::create([
    'owner_type' => User::class,
    'owner_id' => auth()->id(),
    'name' => $request->name,
    // ...
]);

Log::info("Client created", [
    'client_id' => $client->id,
    'owner_id' => $client->owner_id,
    'owner_email' => $client->owner->email,
]);
```

## Riferimenti

- **Polymorphic Relationships**: https://laravel.com/docs/12.x/eloquent-relationships#polymorphic-relationships
- **Passport Client**: https://laravel.com/docs/12.x/passport#managing-clients
- **Eloquent Relationships**: https://laravel.com/docs/12.x/eloquent-relationships
