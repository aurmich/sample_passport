# Spatie QueueableActions - Guida Completa

## Perché QueueableActions invece di Services?

### Problemi dei Services Tradizionali

**Services monolitici:**
```php
class ClientService
{
    public function getAuthenticatedClient(): ?Client { }
    public function getClientPermissions(?Client $client): array { }
    public function getClientRoles(?Client $client): array { }
    public function hasPermission(?Client $client, string $permission): bool { }
    public function hasRole(?Client $client, string $role): bool { }
    public function calculateStats(?Client $client): array { }
    public function sendNotification(?Client $client, string $message): void { }
    // ... cresce all'infinito
}
```

**Problemi:**
- ❌ Violazione Single Responsibility Principle
- ❌ Service diventa "God Object" con troppe responsabilità
- ❌ Difficile testare singole funzionalità
- ❌ Impossibile mettere in coda operazioni specifiche
- ❌ Accoppiamento forte tra operazioni diverse

### Vantaggi delle QueueableActions

**Actions granulari:**
```php
class GetAuthenticatedClientAction
{
    use QueueableAction;
    
    public function execute(): ?Client
    {
        return Auth::guard('api')->client();
    }
}

class SendClientNotificationAction
{
    use QueueableAction;
    
    public function execute(Client $client, string $message): void
    {
        // Può essere messa in coda automaticamente!
        Mail::to($client->owner->email)->send(new ClientNotification($message));
    }
}
```

**Benefici:**
- ✅ **Single Responsibility**: una Action = una responsabilità
- ✅ **Queueable**: metti in coda con `dispatch()`
- ✅ **Testabile**: testa ogni Action in isolamento
- ✅ **Riutilizzabile**: componi Actions diverse
- ✅ **Type Safe**: parametri espliciti
- ✅ **Command Pattern**: logica incapsulata

## Struttura del Progetto

```
app/Actions/
├── Client/
│   ├── GetAuthenticatedClientAction.php
│   ├── GetClientPermissionsAction.php
│   ├── GetClientRolesAction.php
│   ├── CheckClientPermissionAction.php
│   └── CheckClientRoleAction.php
└── User/
    ├── CreateUserAction.php
    ├── UpdateUserAction.php
    └── DeleteUserAction.php
```

## Anatomia di una Action

### Action Base

```php
<?php

declare(strict_types=1);

namespace App\Actions\Client;

use App\Models\Client;
use Spatie\QueueableAction\QueueableAction;

class GetAuthenticatedClientAction
{
    use QueueableAction;

    /**
     * Execute the action.
     */
    public function execute(): ?Client
    {
        return Auth::guard('api')->client();
    }
}
```

### Action con Parametri

```php
class CheckClientPermissionAction
{
    use QueueableAction;

    /**
     * Check if client has specific permission.
     */
    public function execute(?Client $client, string $permission): bool
    {
        if ($client === null) {
            return false;
        }

        return $client->hasPermissionTo($permission);
    }
}
```

### Action Asincrona

```php
class SendClientReportAction
{
    use QueueableAction;

    public function execute(Client $client, Carbon $startDate, Carbon $endDate): void
    {
        $report = $this->generateReport($client, $startDate, $endDate);
        
        Mail::to($client->owner->email)
            ->send(new ClientReport($report));
    }
    
    private function generateReport(Client $client, Carbon $start, Carbon $end): array
    {
        // Logica pesante di generazione report
        return [
            'api_calls' => $client->apiCalls()->whereBetween('created_at', [$start, $end])->count(),
            'errors' => $client->errors()->whereBetween('created_at', [$start, $end])->count(),
        ];
    }
}
```

## Utilizzo nei Controller

### Dependency Injection

```php
class ClientController extends Controller
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
        private readonly GetClientPermissionsAction $getClientPermissions,
        private readonly CheckClientPermissionAction $checkClientPermission,
    ) {
    }

    public function checkPermissions(Request $request): JsonResponse
    {
        $client = $this->getAuthenticatedClient->execute();
        
        return response()->json([
            'client_id' => $client?->id,
            'permissions' => $this->getClientPermissions->execute($client),
            'can_read' => $this->checkClientPermission->execute($client, 'api.read'),
            'can_write' => $this->checkClientPermission->execute($client, 'api.write'),
        ]);
    }
}
```

### Composizione di Actions

```php
class AdminController extends Controller
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
        private readonly GetClientRolesAction $getClientRoles,
        private readonly SendClientReportAction $sendClientReport,
    ) {
    }

    public function requestReport(Request $request): JsonResponse
    {
        $client = $this->getAuthenticatedClient->execute();
        
        // Esegui in modo sincrono
        $this->sendClientReport->execute(
            $client,
            now()->subMonth(),
            now()
        );
        
        // Oppure metti in coda
        $this->sendClientReport
            ->onQueue('reports')
            ->execute($client, now()->subMonth(), now());
        
        return response()->json(['message' => 'Report in coda']);
    }
}
```

## Esecuzione Sincrona vs Asincrona

### Sincrona (Default)

```php
// Esegue immediatamente
$client = $this->getAuthenticatedClient->execute();
```

### Asincrona (Queued)

```php
// Metti in coda l'esecuzione
$this->sendClientReport
    ->onQueue('reports')      // Specifica la coda
    ->delay(now()->addMinutes(5))  // Ritardo opzionale
    ->execute($client, now()->subMonth(), now());
```

### Configurazione Queue per Action

```php
class SendClientReportAction
{
    use QueueableAction;

    public string $queue = 'reports';
    public int $tries = 3;
    public int $timeout = 120;

    public function execute(Client $client, Carbon $start, Carbon $end): void
    {
        // Logica pesante...
    }
}
```

## Testing

### Test Action in Isolamento

```php
test('get authenticated client returns client', function () {
    Passport::actingAsClient($client = Client::factory()->create());
    
    $action = new GetAuthenticatedClientAction();
    $result = $action->execute();
    
    expect($result)
        ->toBeInstanceOf(Client::class)
        ->id->toBe($client->id);
});
```

### Test Action con Mock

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

### Test Action Queueable

```php
test('send report action can be queued', function () {
    Queue::fake();
    
    $client = Client::factory()->create();
    
    dispatch(new SendClientReportAction($client, now()->subMonth(), now()));
    
    Queue::assertPushed(SendClientReportAction::class, function ($job) use ($client) {
        return $job->client->id === $client->id;
    });
});
```

## Best Practices

### 1. Naming Convention

```php
// ✅ Buone
GetAuthenticatedClientAction
CreateUserAction
SendNotificationAction
CalculateStatisticsAction

// ❌ Cattive
ClientAction
UserStuff
DoThings
```

### 2. Parametri Espliciti

```php
// ✅ Buona
public function execute(Client $client, string $permission): bool

// ❌ Cattiva
public function execute(array $data): bool
```

### 3. Type Hints Completi

```php
// ✅ Buona
public function execute(?Client $client): array

// ❌ Cattiva
public function execute($client)
```

### 4. Una Responsabilità

```php
// ✅ Buona - fa UNA cosa
class GetClientPermissionsAction
{
    public function execute(?Client $client): array
    {
        return $client?->getAllPermissions()->pluck('name')->toArray() ?? [];
    }
}

// ❌ Cattiva - fa troppe cose
class ClientManagementAction
{
    public function execute(Client $client, string $operation, ...$args)
    {
        switch ($operation) {
            case 'permissions': return $client->getAllPermissions();
            case 'roles': return $client->getRoleNames();
            case 'stats': return $this->calculateStats($client);
            // NO! Crea Actions separate!
        }
    }
}
```

### 5. Validazione nei Form Requests

```php
// ❌ NO - validazione nell'Action
class CreateUserAction
{
    public function execute(array $data): User
    {
        if (!isset($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new ValidationException('Email non valida');
        }
        // ...
    }
}

// ✅ SI - validazione nel FormRequest
class StoreUserRequest extends FormRequest
{
    public function rules(): array
    {
        return ['email' => 'required|email|unique:users'];
    }
}

class CreateUserAction
{
    public function execute(string $name, string $email): User
    {
        return User::create(['name' => $name, 'email' => $email]);
    }
}
```

## Composizione di Actions

### Action che Chiama Altre Actions

```php
class GenerateClientDashboardAction
{
    public function __construct(
        private readonly GetClientPermissionsAction $getPermissions,
        private readonly GetClientRolesAction $getRoles,
        private readonly CalculateClientStatsAction $calculateStats,
    ) {
    }

    public function execute(Client $client): array
    {
        return [
            'client' => $client,
            'permissions' => $this->getPermissions->execute($client),
            'roles' => $this->getRoles->execute($client),
            'stats' => $this->calculateStats->execute($client),
        ];
    }
}
```

## Migrazione da Services a Actions

### Prima (Service)

```php
class ClientService
{
    public function getAuthenticatedClient(): ?Client { }
    public function getClientPermissions(?Client $client): array { }
    public function hasPermission(?Client $client, string $permission): bool { }
}

class ClientController extends Controller
{
    public function __construct(private readonly ClientService $clientService) {}
    
    public function test()
    {
        $client = $this->clientService->getAuthenticatedClient();
        $permissions = $this->clientService->getClientPermissions($client);
    }
}
```

### Dopo (Actions)

```php
// Dividi in Actions separate
class GetAuthenticatedClientAction { }
class GetClientPermissionsAction { }
class CheckClientPermissionAction { }

class ClientController extends Controller
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getClient,
        private readonly GetClientPermissionsAction $getPermissions,
    ) {}
    
    public function test()
    {
        $client = $this->getClient->execute();
        $permissions = $this->getPermissions->execute($client);
    }
}
```

## Performance e Caching

### Caching nei Controller

```php
public function checkPermissions(Request $request): JsonResponse
{
    $client = $this->getAuthenticatedClient->execute();
    
    $permissions = Cache::remember(
        "client.{$client->id}.permissions",
        now()->addHour(),
        fn () => $this->getClientPermissions->execute($client)
    );
    
    return response()->json(['permissions' => $permissions]);
}
```

### Action con Caching Interno

```php
class GetClientPermissionsAction
{
    use QueueableAction;

    public function execute(?Client $client): array
    {
        if ($client === null) {
            return [];
        }

        return Cache::remember(
            "client.{$client->id}.permissions",
            now()->addHour(),
            fn () => $client->getAllPermissions()->pluck('name')->toArray()
        );
    }
}
```

## Vantaggi Rispetto ai Services

| Aspetto | Services | QueueableActions |
|---------|----------|------------------|
| **Responsabilità** | Multipla (God Object) | Singola (SRP) |
| **Testabilità** | Complessa | Semplice |
| **Riutilizzabilità** | Limitata | Elevata |
| **Queue Support** | Manuale | Automatico |
| **Composizione** | Difficile | Facile |
| **Type Safety** | Media | Alta |
| **Manutenibilità** | Bassa | Alta |

## Conclusioni

Le **Spatie QueueableActions** offrono un approccio più moderno, granulare e manutenibile rispetto ai Services tradizionali:

✅ **Più SOLID**: ogni Action rispetta Single Responsibility  
✅ **Più Testabile**: test isolati per ogni Action  
✅ **Più Flessibile**: componi Actions come preferisci  
✅ **Più Performante**: metti in coda operazioni pesanti facilmente  
✅ **Più Manutenibile**: modifiche localizzate in singole Actions  

**Filosofia**: "Piccoli mattoncini riutilizzabili invece di monoliti giganti"

## Collegamenti Correlati

- [Architettura API](./api-architecture.md) - Panoramica completa dell'architettura
- [Spatie QueueableActions Docs](https://github.com/spatie/laravel-queueable-action) - Documentazione ufficiale
- [Testing Configuration](./testing-configuration.md) - Come testare le Actions


