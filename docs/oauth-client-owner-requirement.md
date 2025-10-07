# OAuth Client Owner Requirement - Guida Critica

## ⚠️ Problema Comune: "Client non ha un owner associato"

### Errore
```json
{
  "error": "Client non ha un owner associato"
}
```

Questo errore si verifica quando un client OAuth2 tenta di accedere alle API che richiedono un owner, ma il client è stato creato senza `owner_type` e `owner_id`.

## 🔍 Causa del Problema

### Client Creati Senza Owner

Quando si crea un client OAuth2 con il comando standard:

```bash
php artisan passport:client --client
```

Laravel Passport crea un client **SENZA owner**:

```php
// Risultato nel database
[
    'id' => '0199c091-2308-71ff-811a-747f2410b71c',
    'owner_type' => null,    // ❌ NULL
    'owner_id' => null,      // ❌ NULL
    'name' => 'Survey API Client',
    'secret' => 'xxx',
    'grant_types' => ['client_credentials'],
]
```

### Perché è un Problema?

Molte API hanno bisogno di:
1. **Tracciare chi sta facendo le richieste** (audit trail)
2. **Verificare permessi a livello utente** (policy basate su user)
3. **Associare risorse create al proprietario finale** (surveys, contacts, etc.)

Senza un owner:
- ❌ Non si può risalire all'utente responsabile
- ❌ Le policy che verificano ownership falliscono
- ❌ I log non hanno info su chi ha fatto l'azione
- ❌ Le risorse create non hanno un proprietario identificabile

## ✅ Soluzione 1: Creare Client con Owner (Raccomandato)

### Metodo A: Via Database/Tinker

```php
// 1. Crea il client con artisan
php artisan passport:client --client

// Output:
// Client ID: 0199c091-2308-71ff-811a-747f2410b71c
// Client Secret: cOEUPSSGtEJDF5tAwvyudjiyf6ZJNFGrzJ3XVAhS

// 2. Assegna un owner via tinker
php artisan tinker
```

```php
// In tinker
DB::table('oauth_clients')
    ->where('id', '0199c091-2308-71ff-811a-747f2410b71c')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,  // ID dell'utente proprietario
    ]);

// Verifica
$client = DB::table('oauth_clients')
    ->where('id', '0199c091-2308-71ff-811a-747f2410b71c')
    ->first();
    
echo "Owner Type: {$client->owner_type}\n";  // App\Models\User
echo "Owner ID: {$client->owner_id}\n";      // 1
```

### Metodo B: Via ClientRepository

```php
use App\Models\User;
use Laravel\Passport\ClientRepository;

$user = User::find(1); // Utente che sarà proprietario
$clientRepository = app(ClientRepository::class);

$client = $clientRepository->create(
    userId: $user->id,
    name: 'Survey API Client',
    redirect: '',  // Vuoto per client_credentials
    personalAccess: false,
    password: false,
    confidential: true  // Genera un secret
);

echo "Client ID: {$client->id}\n";
echo "Client Secret: {$client->secret}\n";
echo "Owner ID: {$client->user_id}\n";  // Già associato!
```

### Metodo C: Comando Artisan Custom

```php
// app/Console/Commands/CreateOAuthClientWithOwner.php
namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Laravel\Passport\ClientRepository;

class CreateOAuthClientWithOwner extends Command
{
    protected $signature = 'passport:client-with-owner 
                            {user_id : ID dell\'utente proprietario}
                            {name : Nome del client}
                            {--client : Client Credentials Grant}';

    protected $description = 'Crea un OAuth client con owner obbligatorio';

    public function handle(ClientRepository $clients): int
    {
        $userId = $this->argument('user_id');
        $user = User::findOrFail($userId);

        $this->info("Creazione client per: {$user->name} ({$user->email})");

        $client = $clients->create(
            userId: $user->id,
            name: $this->argument('name'),
            redirect: '',
            personalAccess: false,
            password: false,
            confidential: true
        );

        $this->info("\n✅ Client creato con successo!");
        $this->table(
            ['Campo', 'Valore'],
            [
                ['Client ID', $client->id],
                ['Client Secret', $client->plainSecret ?? $client->secret],
                ['Owner ID', $client->user_id],
                ['Owner Name', $user->name],
                ['Owner Email', $user->email],
            ]
        );

        $this->warn("\n⚠️  Salva il Client Secret - non verrà mostrato di nuovo!");

        return 0;
    }
}
```

**Utilizzo:**
```bash
php artisan passport:client-with-owner 1 "Survey API Client" --client
```

## ✅ Soluzione 2: Modificare API per Supportare Client Senza Owner

Se hai client che **non devono** avere un owner (es: servizi di sistema), modifica le API:

### Prima (richiede owner)
```php
public function createContacts(CreateContactsRequest $request): JsonResponse
{
    $client = Auth::guard('api')->client();
    
    // ❌ Fallisce se owner è null
    if (!$client->owner) {
        return response()->json(['error' => 'Client non ha un owner associato'], 401);
    }
    
    $user = $client->owner;
    // ...
}
```

### Dopo (gestisce entrambi i casi)
```php
public function createContacts(CreateContactsRequest $request): JsonResponse
{
    $client = Auth::guard('api')->client();
    
    // ✅ Gestisci entrambi i casi
    $owner = $client->owner; // Può essere null
    
    if ($owner) {
        // Logica con owner (user context)
        $this->logAction("User {$owner->name} created contacts");
    } else {
        // Logica senza owner (system context)
        $this->logAction("System client {$client->name} created contacts");
    }
    
    // ...
}
```

## 📊 Verifica Owner di un Client

### Via Tinker
```php
php artisan tinker

// Verifica singolo client
$client = DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID')
    ->first();

echo "Owner Type: " . ($client->owner_type ?? 'NULL') . "\n";
echo "Owner ID: " . ($client->owner_id ?? 'NULL') . "\n";

// Lista tutti i client con/senza owner
echo "Clients CON owner:\n";
DB::table('oauth_clients')
    ->whereNotNull('owner_id')
    ->get(['id', 'name', 'owner_type', 'owner_id'])
    ->each(fn($c) => dump($c));

echo "\nClients SENZA owner:\n";
DB::table('oauth_clients')
    ->whereNull('owner_id')
    ->get(['id', 'name'])
    ->each(fn($c) => dump($c));
```

### Via SQL
```sql
-- Verifica owner di un client specifico
SELECT id, name, owner_type, owner_id 
FROM oauth_clients 
WHERE id = 'YOUR-CLIENT-ID';

-- Tutti i client senza owner
SELECT id, name, created_at 
FROM oauth_clients 
WHERE owner_id IS NULL;

-- Tutti i client con owner + info user
SELECT 
    c.id, 
    c.name AS client_name, 
    u.id AS user_id, 
    u.name AS user_name, 
    u.email
FROM oauth_clients c
LEFT JOIN users u ON c.owner_id = u.id
WHERE c.owner_type = 'App\\Models\\User';
```

## 🔧 Fix per Client Esistenti

Se hai già client senza owner che devono averne uno:

```php
// Script one-time per fix
php artisan tinker

// Assegna owner a tutti i client senza owner
$defaultUserId = 1; // ID dell'utente di default

DB::table('oauth_clients')
    ->whereNull('owner_id')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => $defaultUserId,
    ]);

echo "Clients aggiornati con owner di default (User ID: {$defaultUserId})\n";
```

## 📝 Best Practices

### 1. Sempre Specificare Owner per Client Business

```bash
# ❌ NO - per API business
php artisan passport:client --client

# ✅ SÌ - con owner esplicito
php artisan passport:client-with-owner 1 "Client Name" --client
```

### 2. Client di Sistema Possono Non Avere Owner

Per servizi interni senza contesto utente:
```bash
# ✅ OK per system services
php artisan passport:client --client --name="System Background Service"
```

Ma assicurati che le API gestiscano questo caso:
```php
$owner = $client->owner;
if (!$owner) {
    Log::info('System client accessed API', ['client_id' => $client->id]);
}
```

### 3. Documenta Owner nei Seed/Factory

```php
// database/seeders/OAuthClientSeeder.php
public function run(): void
{
    $user = User::firstOrCreate(
        ['email' => 'admin@example.com'],
        ['name' => 'Admin User', 'password' => bcrypt('password')]
    );

    $client = Client::create([
        'owner_type' => User::class,  // ✅ Esplicito
        'owner_id' => $user->id,
        'name' => 'Development Client',
        'secret' => Hash::make('secret'),
        'redirect_uris' => [],
        'grant_types' => ['client_credentials'],
        'revoked' => false,
    ]);

    $this->command->info("Client creato per: {$user->email}");
}
```

### 4. Validazione Owner nelle Policy

```php
// app/Policies/SurveyPolicy.php
public function createContacts(?Client $client, Survey $survey): bool
{
    if (!$client) {
        return false;
    }

    // Verifica ownership diretta del client
    if ($survey->client_id !== $client->id) {
        return false;
    }

    // Se richiedi owner obbligatorio
    if (!$client->owner_id) {
        Log::warning('Client without owner tried to access survey', [
            'client_id' => $client->id,
            'survey_id' => $survey->id,
        ]);
        return false;
    }

    return true;
}
```

## 🔍 Debug Checklist

Quando vedi l'errore "Client non ha un owner associato":

1. **Verifica client nel database**
   ```bash
   php artisan tinker
   DB::table('oauth_clients')->where('id', 'CLIENT_ID')->first()
   ```

2. **Controlla se owner_id è NULL**
   ```php
   $client->owner_id === null  // Se true, questo è il problema
   ```

3. **Assegna un owner**
   ```php
   DB::table('oauth_clients')
       ->where('id', 'CLIENT_ID')
       ->update(['owner_type' => 'App\\Models\\User', 'owner_id' => 1]);
   ```

4. **Ri-testa l'API**
   ```bash
   php extras/create_survey_contacts.php
   ```

5. **Verifica nei log**
   ```bash
   tail -f storage/logs/laravel.log
   ```

## 🎯 Esempi Completi

### Esempio 1: Setup Completo Nuovo Progetto

```bash
# 1. Crea un utente
php artisan tinker
$user = User::create([
    'name' => 'API Admin',
    'email' => 'api@example.com',
    'password' => bcrypt('password'),
]);
exit

# 2. Crea client con owner
php artisan tinker
$clientRepo = app(\Laravel\Passport\ClientRepository::class);
$client = $clientRepo->create(
    userId: 1,
    name: 'Production API Client',
    redirect: '',
    personalAccess: false,
    password: false,
    confidential: true
);

echo "Client ID: {$client->id}\n";
echo "Secret: {$client->secret}\n";
exit

# 3. Associa survey al client
php artisan tinker
DB::table('surveys')
    ->where('id', 1)
    ->update(['client_id' => 'CLIENT_ID_FROM_STEP2']);
exit

# 4. Testa API
php extras/create_survey_contacts.php
```

### Esempio 2: Fix Client Esistente

```bash
# Hai già un client ma dà errore owner
# Client ID: 0199c091-2308-71ff-811a-747f2410b71c

php artisan tinker

# Trova/crea un utente
$user = User::firstOrCreate(
    ['email' => 'admin@example.com'],
    ['name' => 'Admin', 'password' => bcrypt('password')]
);

# Assegna owner al client
DB::table('oauth_clients')
    ->where('id', '0199c091-2308-71ff-811a-747f2410b71c')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => $user->id,
    ]);

echo "✅ Owner assegnato!\n";
echo "User: {$user->name} ({$user->email})\n";
exit

# Ri-testa
php extras/create_survey_contacts.php
```

## 📚 Riferimenti Correlati

- [client-owner-relationship.md](./client-owner-relationship.md) - Relazione polimorfica owner
- [passport-oauth-clients.md](./passport-oauth-clients.md) - Struttura completa oauth_clients
- [ownership-chain.md](./ownership-chain.md) - Catena di ownership a 4 livelli
- [survey-contacts-api.md](./survey-contacts-api.md) - API che richiede owner

## 🚨 Errori Correlati

### "Undefined property: stdClass::$owner_id"
```php
// Causa: accedi a owner_id senza null check
$ownerId = $client->owner_id;  // ❌

// Fix
$ownerId = $client->owner_id ?? null;  // ✅
```

### "Call to a member function on null"
```php
// Causa: chiami metodi su owner null
$ownerName = $client->owner->name;  // ❌

// Fix
$ownerName = $client->owner?->name ?? 'System';  // ✅
```

### Policy sempre fallisce
```php
// Causa: policy verifica owner ma è null
if ($client->owner->id === $survey->user_id) { }  // ❌

// Fix
if ($client->owner && $client->owner->id === $survey->user_id) { }  // ✅
```

## 🎓 Conclusione

**REGOLA D'ORO**: 
- Client per **business logic** (survey, contacts, risorse utente) → **DEVE avere owner**
- Client per **system services** (cron, background jobs) → **PUÒ non avere owner**

Quando in dubbio, **assegna sempre un owner**. È più facile ignorare un owner esistente che gestire un owner mancante in produzione.
