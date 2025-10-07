# Migrazione da Services a QueueableActions ⚡

## Panoramica

Migrazione completata con successo da **Services tradizionali** a **Spatie QueueableActions** per una architettura più moderna, granulare e manutenibile.

## Cosa È Cambiato

### ❌ Prima: Services Monolitici

```php
// app/Services/ClientService.php (RIMOSSO)
class ClientService
{
    public function getAuthenticatedClient(): ?Client { }
    public function getClientPermissions(?Client $client): array { }
    public function getClientRoles(?Client $client): array { }
    public function hasPermission(?Client $client, string $permission): bool { }
    public function hasRole(?Client $client, string $role): bool { }
}

// Controller
class ClientController extends Controller
{
    public function __construct(
        private readonly ClientService $clientService
    ) {}
    
    public function test()
    {
        $client = $this->clientService->getAuthenticatedClient();
        $permissions = $this->clientService->getClientPermissions($client);
    }
}
```

**Problemi:**
- ❌ Singolo service con troppe responsabilità
- ❌ Diventa "God Object" con l'aggiunta di funzionalità
- ❌ Difficile testare singole operazioni
- ❌ Impossibile mettere in coda operazioni specifiche
- ❌ Violazione Single Responsibility Principle

### ✅ Dopo: QueueableActions Granulari

```php
// app/Actions/Client/GetAuthenticatedClientAction.php
class GetAuthenticatedClientAction
{
    use QueueableAction;
    
    public function execute(): ?Client
    {
        return Auth::guard('api')->client();
    }
}

// app/Actions/Client/GetClientPermissionsAction.php
class GetClientPermissionsAction
{
    use QueueableAction;
    
    public function execute(?Client $client): array
    {
        return $client?->getAllPermissions()->pluck('name')->toArray() ?? [];
    }
}

// Controller
class ClientController extends Controller
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
        private readonly GetClientPermissionsAction $getClientPermissions,
    ) {}
    
    public function test()
    {
        $client = $this->getAuthenticatedClient->execute();
        $permissions = $this->getClientPermissions->execute($client);
    }
}
```

**Vantaggi:**
- ✅ Ogni Action ha una sola responsabilità
- ✅ Facilmente testabili in isolamento
- ✅ Possono essere messe in coda automaticamente
- ✅ Composizione flessibile
- ✅ Rispetta Single Responsibility Principle

## Actions Create

### 1. GetAuthenticatedClientAction
**File:** `app/Actions/Client/GetAuthenticatedClientAction.php`

**Responsabilità:** Recuperare il client autenticato dal guard API

**Utilizzo:**
```php
$client = $this->getAuthenticatedClient->execute();
```

### 2. GetClientPermissionsAction
**File:** `app/Actions/Client/GetClientPermissionsAction.php`

**Responsabilità:** Ottenere l'array dei permessi di un client

**Utilizzo:**
```php
$permissions = $this->getClientPermissions->execute($client);
```

### 3. GetClientRolesAction
**File:** `app/Actions/Client/GetClientRolesAction.php`

**Responsabilità:** Ottenere l'array dei ruoli di un client

**Utilizzo:**
```php
$roles = $this->getClientRoles->execute($client);
```

### 4. CheckClientPermissionAction
**File:** `app/Actions/Client/CheckClientPermissionAction.php`

**Responsabilità:** Verificare se un client ha un permesso specifico

**Utilizzo:**
```php
$canRead = $this->checkClientPermission->execute($client, 'api.read');
```

### 5. CheckClientRoleAction
**File:** `app/Actions/Client/CheckClientRoleAction.php`

**Responsabilità:** Verificare se un client ha un ruolo specifico

**Utilizzo:**
```php
$isAdmin = $this->checkClientRole->execute($client, 'admin-client');
```

## Migrazione Controller

### ClientController

**Prima:**
```php
public function __construct(
    private readonly ClientService $clientService
) {}

public function checkPermissions(): JsonResponse
{
    $client = $this->clientService->getAuthenticatedClient();
    
    return response()->json([
        'permissions' => $this->clientService->getClientPermissions($client),
        'roles' => $this->clientService->getClientRoles($client),
        'can_read' => $this->clientService->hasPermission($client, 'api.read'),
    ]);
}
```

**Dopo:**
```php
public function __construct(
    private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
    private readonly GetClientPermissionsAction $getClientPermissions,
    private readonly GetClientRolesAction $getClientRoles,
    private readonly CheckClientPermissionAction $checkClientPermission,
) {}

public function checkPermissions(): JsonResponse
{
    $client = $this->getAuthenticatedClient->execute();
    
    return response()->json([
        'permissions' => $this->getClientPermissions->execute($client),
        'roles' => $this->getClientRoles->execute($client),
        'can_read' => $this->checkClientPermission->execute($client, 'api.read'),
    ]);
}
```

### UserController

**Prima:**
```php
public function __construct(
    private readonly ClientService $clientService
) {}

public function index(): JsonResponse
{
    $client = $this->clientService->getAuthenticatedClient();
    
    return response()->json([
        'users' => $this->getMockUsers(),
        'permissions' => $this->clientService->getClientPermissions($client),
    ]);
}
```

**Dopo:**
```php
public function __construct(
    private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
    private readonly GetClientPermissionsAction $getClientPermissions,
) {}

public function index(): JsonResponse
{
    $client = $this->getAuthenticatedClient->execute();
    
    return response()->json([
        'users' => $this->getMockUsers(),
        'permissions' => $this->getClientPermissions->execute($client),
    ]);
}
```

### AdminController

**Prima:**
```php
public function __construct(
    private readonly ClientService $clientService
) {}

public function stats(): JsonResponse
{
    $client = $this->clientService->getAuthenticatedClient();
    
    return response()->json([
        'stats' => $this->getMockStats(),
        'roles' => $this->clientService->getClientRoles($client),
    ]);
}
```

**Dopo:**
```php
public function __construct(
    private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
    private readonly GetClientRolesAction $getClientRoles,
) {}

public function stats(): JsonResponse
{
    $client = $this->getAuthenticatedClient->execute();
    
    return response()->json([
        'stats' => $this->getMockStats(),
        'roles' => $this->getClientRoles->execute($client),
    ]);
}
```

## Testing

### Test Invariati ✅
Tutti i 48 test esistenti continuano a passare senza modifiche:

```bash
Tests:    5 skipped, 48 passed (98 assertions)
Duration: 19.90s
```

**Zero regressioni** - la migrazione è completamente trasparente per i test!

### Nuovo Testing Pattern

#### Test Action in Isolamento

```php
test('get authenticated client action returns client', function () {
    Passport::actingAsClient($client = Client::factory()->create());
    
    $action = new GetAuthenticatedClientAction();
    $result = $action->execute();
    
    expect($result)
        ->toBeInstanceOf(Client::class)
        ->id->toBe($client->id);
});

test('get client permissions returns empty array for null client', function () {
    $action = new GetClientPermissionsAction();
    $result = $action->execute(null);
    
    expect($result)->toBe([]);
});
```

#### Mock Actions nei Controller Test

```php
test('controller uses get authenticated client action', function () {
    $mockAction = Mockery::mock(GetAuthenticatedClientAction::class);
    $mockAction->shouldReceive('execute')
        ->once()
        ->andReturn(Client::factory()->create());
    
    $this->app->instance(GetAuthenticatedClientAction::class, $mockAction);
    
    $response = $this->getJson('/api/test');
    
    $response->assertOk();
});
```

## Vantaggi della Migrazione

### 1. Single Responsibility ✅
Ogni Action fa **esattamente una cosa**:
- `GetAuthenticatedClientAction`: recupera client
- `GetClientPermissionsAction`: recupera permessi
- `CheckClientPermissionAction`: verifica permesso

Invece di un service con 5+ responsabilità.

### 2. Testabilità ✅
```php
// Testa singola Action senza dipendenze
test('check permission works', function () {
    $client = Client::factory()->create();
    $client->givePermissionTo('api.read');
    
    $action = new CheckClientPermissionAction();
    
    expect($action->execute($client, 'api.read'))->toBeTrue();
    expect($action->execute($client, 'api.write'))->toBeFalse();
});
```

### 3. Queueable Support ✅
```php
// Esempio: Action asincrona
class SendClientReportAction
{
    use QueueableAction;
    
    public string $queue = 'reports';
    
    public function execute(Client $client): void
    {
        // Operazione pesante
    }
}

// Metti in coda facilmente
$this->sendClientReport->execute($client);  // sincrono
$this->sendClientReport->onQueue('reports')->execute($client);  // asincrono
```

### 4. Composizione ✅
```php
// Componi Actions insieme
class GenerateClientDashboardAction
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getClient,
        private readonly GetClientPermissionsAction $getPermissions,
        private readonly GetClientRolesAction $getRoles,
    ) {}
    
    public function execute(): array
    {
        $client = $this->getClient->execute();
        
        return [
            'client' => $client,
            'permissions' => $this->getPermissions->execute($client),
            'roles' => $this->getRoles->execute($client),
        ];
    }
}
```

### 5. Dependency Injection Granulare ✅
```php
// Inietta solo le Actions necessarie
class SimpleController extends Controller
{
    // Solo l'Action di cui ho bisogno
    public function __construct(
        private readonly GetAuthenticatedClientAction $getClient,
    ) {}
}

// Invece di iniettare un service intero con 10+ metodi
```

## Comparazione Finale

| Aspetto | Services | QueueableActions |
|---------|----------|------------------|
| **File** | 1 service monolitico | 5 actions granulari |
| **Responsabilità** | Multipla (5+) | Singola (1) |
| **LOC per operazione** | N/A (mescolato) | ~15 linee |
| **Testabilità** | Media | Alta |
| **Mockability** | Service intero | Action specifica |
| **Queue Support** | Manuale | Automatico |
| **Composizione** | Difficile | Facile |
| **Riutilizzabilità** | Bassa | Alta |
| **Manutenibilità** | Bassa (crescita) | Alta (costante) |

## Package Installato

```bash
composer require spatie/laravel-queueable-action
```

**Versione:** `^2.16`  
**Documentazione:** https://github.com/spatie/laravel-queueable-action

## File Modificati

### Creati ✨
- `app/Actions/Client/GetAuthenticatedClientAction.php`
- `app/Actions/Client/GetClientPermissionsAction.php`
- `app/Actions/Client/GetClientRolesAction.php`
- `app/Actions/Client/CheckClientPermissionAction.php`
- `app/Actions/Client/CheckClientRoleAction.php`

### Aggiornati 📝
- `app/Http/Controllers/Api/ClientController.php`
- `app/Http/Controllers/Api/UserController.php`
- `app/Http/Controllers/Api/AdminController.php`

### Rimossi 🗑️
- `app/Services/ClientService.php`

### Documentazione 📚
- `docs/queueable-actions.md` (nuovo)
- `docs/api-architecture.md` (aggiornato)
- `docs/refactoring-summary.md` (aggiornato)
- `docs/README.md` (aggiornato)
- `docs/migration-services-to-actions.md` (questo file)

## Best Practices Stabilite

### 1. Naming
```php
// Pattern: {Verb}{Noun}Action
GetAuthenticatedClientAction
CheckClientPermissionAction
SendClientReportAction
CalculateClientStatisticsAction
```

### 2. Metodo execute()
```php
// Sempre usare execute() come metodo principale
public function execute(/* parametri espliciti */): TypeHint
```

### 3. Type Safety
```php
// Type hints espliciti sempre
public function execute(?Client $client, string $permission): bool
```

### 4. Una Responsabilità
```php
// Ogni Action fa UNA cosa sola
class GetClientPermissionsAction  // ✅
class ManageClientAction          // ❌ (troppo generico)
```

### 5. Parametri Espliciti
```php
// ✅ Parametri espliciti
public function execute(Client $client, string $permission): bool

// ❌ Array generico
public function execute(array $data): mixed
```

## Conclusione

Migrazione completata con successo! 🎉

**Risultati:**
- ✅ Zero regressioni (48/48 test passanti)
- ✅ Codice più pulito e manutenibile
- ✅ Architettura più moderna
- ✅ Maggiore testabilità
- ✅ Supporto queue nativo
- ✅ Composizione flessibile

**Filosofia:**
> "Piccoli mattoncini riutilizzabili invece di monoliti giganti"

---

*Migrazione completata il 2025-10-07*  
*Zero downtime, zero breaking changes*  
*Test Status: ✅ 48/48 passed*


