# Architettura API - DRY, KISS, SOLID

## Panoramica

Il sistema API è stato ristrutturato seguendo i principi **DRY** (Don't Repeat Yourself), **KISS** (Keep It Simple, Stupid) e **SOLID** per garantire maggiore manutenibilità, testabilità e robustezza.

## Struttura del Progetto

### 1. Resources (Trasformazione Dati)

Le classi Resource gestiscono la trasformazione dei modelli in risposte JSON consistenti:

- **`ClientResource`**: Trasforma il modello Client in formato API
- **`OwnerResource`**: Trasforma i dati del proprietario (User) del client

**Vantaggi:**
- Type safety con PHPDoc e type hints
- Trasformazioni riutilizzabili
- Struttura consistente delle risposte
- Controllo centralizzato sui dati esposti

```php
// Utilizzo automatico del resource
return response()->json([
    'client' => new ClientResource($client),
]);
```

### 2. Actions (Business Logic - Spatie QueueableActions)

Utilizziamo **Spatie QueueableActions** invece dei Services tradizionali per una maggiore granularità e flessibilità.

**Actions disponibili:**
```
app/Actions/Client/
├── GetAuthenticatedClientAction.php    # Recupero client autenticato
├── GetClientPermissionsAction.php      # Lista permessi client
├── GetClientRolesAction.php            # Lista ruoli client
├── CheckClientPermissionAction.php     # Verifica permesso specifico
└── CheckClientRoleAction.php           # Verifica ruolo specifico
```

**Esempio Action:**
```php
class GetAuthenticatedClientAction
{
    use QueueableAction;

    public function execute(): ?Client
    {
        return Auth::guard('api')->client();
    }
}
```

**Vantaggi:**
- ✅ **Single Responsibility**: ogni Action fa UNA cosa sola
- ✅ **Queueable**: possono essere messe in coda automaticamente
- ✅ **Testabilità**: facili da mockare e testare in isolamento
- ✅ **Riutilizzabili**: invocabili ovunque nel codice
- ✅ **Type Safe**: parametri e return type espliciti
- ✅ **Command Pattern**: logica incapsulata in oggetti eseguibili

### 3. Controllers (Coordinamento)

I controller sono leggeri e si occupano solo di:
- Validare le richieste
- Eseguire le Actions appropriate tramite Dependency Injection
- Restituire le risposte

**Struttura:**
```
app/Http/Controllers/Api/
├── ClientController.php    # Diagnostica e info client
├── UserController.php      # CRUD utenti (con permessi)
└── AdminController.php     # Operazioni admin (con ruoli)
```

**Esempio utilizzo Actions nei Controller:**
```php
class ClientController extends Controller
{
    public function __construct(
        private readonly GetAuthenticatedClientAction $getAuthenticatedClient,
        private readonly GetClientPermissionsAction $getClientPermissions,
    ) {}

    public function test(Request $request): JsonResponse
    {
        $client = $this->getAuthenticatedClient->execute();
        
        return response()->json([
            'client' => new ClientResource($client),
            'permissions' => $this->getClientPermissions->execute($client),
        ]);
    }
}
```

**Vantaggi:**
- ✅ Dependency Injection delle Actions
- ✅ Controller focalizzati e leggibili
- ✅ Facili da testare (Actions mockabili)
- ✅ Rispettano Open/Closed Principle

### 4. Routes (Definizione Endpoints)

Il file `routes/api.php` è ora pulito e dichiarativo:

```php
// Prima: 144 righe con logica duplicata
// Dopo: 30 righe pulite e manutenibili

Route::middleware('client')->group(function (): void {
    Route::get('/test', [ClientController::class, 'test']);
    Route::get('/ping', [ClientController::class, 'ping']);
});
```

**Vantaggi:**
- DRY: nessuna duplicazione di codice
- KISS: facile da leggere e capire
- Manutenibilità: modifiche centralizzate nei controller
- Scalabilità: facile aggiungere nuove route

## Principi Applicati

### DRY (Don't Repeat Yourself)

**Prima:**
```php
// Ripetuto in ogni route (8 volte)
$client = Auth::guard('api')->client();

// Trasformazione client ripetuta (6 volte)
'client' => [
    'id' => $client?->id,
    'name' => $client?->name,
    'owner' => $client?->owner ? [...] : null,
],
```

**Dopo:**
```php
// Centralizzato in Action (1 implementazione)
$client = $this->getAuthenticatedClient->execute();

// Resource riutilizzabile (1 definizione)
return new ClientResource($client);
```

### KISS (Keep It Simple, Stupid)

**Prima:**
- 144 righe di route con logica inline
- Closure anonimi complessi
- Dati mock hardcoded nelle route

**Dopo:**
- 30 righe di route pulite
- Controller dedicati con metodi chiari
- **QueueableActions** per la logica, Resource per le trasformazioni
- Mock isolati in metodi privati
- Ogni Action è una classe dedicata e testabile

### SOLID

#### Single Responsibility Principle
- **Resources**: solo trasformazione dati
- **Actions**: solo logica di business (una responsabilità per Action)
- **Controllers**: solo coordinamento
- **Routes**: solo definizione endpoint

#### Open/Closed Principle
- Estensibile senza modificare codice esistente
- Nuove funzionalità = nuovi controller/service

#### Liskov Substitution Principle
- Resources estendono `JsonResource` correttamente
- Controllers estendono base `Controller`

#### Interface Segregation Principle
- Service con interfaccia chiara e focalizzata
- Metodi specifici per ogni operazione

#### Dependency Inversion Principle
- Dependency injection nei controller
- Dipendenze da astrazioni (Actions)
- Actions invocabili e componibili

## Robustezza

### Type Safety
```php
// Strict types in tutti i file
declare(strict_types=1);

// Type hints espliciti
public function getAuthenticatedClient(): ?Client
public function getClientPermissions(?Client $client): array
```

### Error Handling
- Null safety con null coalescing operator
- Controlli espliciti nei service
- Response codes appropriati (201, 404, etc.)

### Testabilità
```php
// Actions mockabili per unit test
$action = Mockery::mock(GetAuthenticatedClientAction::class);
$action->shouldReceive('execute')
    ->andReturn($mockClient);

// Oppure testare le Actions in isolamento
test('get authenticated client action works', function () {
    $client = (new GetAuthenticatedClientAction())->execute();
    expect($client)->toBeInstanceOf(Client::class);
});
```

### PHPStan Compliance
- Livello massimo di analisi statica
- PHPDoc completi con `@var`, `@param`, `@return`
- Mixin annotations per autocompletamento IDE

## Migrazione da Vecchia a Nuova Architettura

### Compatibilità
✅ Tutte le route esistenti mantengono lo stesso comportamento  
✅ Le risposte JSON sono identiche  
✅ I test esistenti passano senza modifiche  
✅ Zero breaking changes per i consumatori API  

### Test Eseguiti
```bash
php artisan test --filter ApiRoutesTest

Tests:    5 passed (22 assertions)
Duration: 5.62s
```

## Benefici Concreti

### Manutenibilità
- Modifiche centralizzate (es. cambio struttura client = solo ClientResource)
- Facile aggiungere nuove funzionalità
- Riduzione bug da copy-paste

### Performance
- Nessun overhead (solo riorganizzazione codice)
- Possibilità di caching nei service
- Query ottimizzabili nei service

### Developer Experience
- Codice più leggibile
- Autocompletamento IDE migliorato
- Debugging più semplice
- Onboarding più veloce per nuovi sviluppatori

## Best Practices

### Aggiunta Nuovo Endpoint

1. **Creare/aggiornare Controller**
```php
public function newEndpoint(Request $request): JsonResponse
{
    $client = $this->clientService->getAuthenticatedClient();
    // logica...
    return response()->json([...]);
}
```

2. **Aggiungere Route**
```php
Route::middleware('client')->group(function (): void {
    Route::get('/new', [Controller::class, 'newEndpoint']);
});
```

3. **Creare Test**
```php
test('new endpoint works', function () {
    Passport::actingAsClient($this->client);
    $response = $this->getJson('/api/new');
    $response->assertOk();
});
```

### Aggiunta Nuova Logica Business

1. **Creare nuova Action**
```php
class GetClientStatisticsAction
{
    use QueueableAction;

    public function execute(Client $client): array
    {
        return [
            'api_calls' => $client->api_calls_count,
            'last_access' => $client->last_access_at,
        ];
    }
}
```

2. **Iniettare nel Controller**
```php
public function __construct(
    private readonly GetClientStatisticsAction $getStatistics,
) {}
```

3. **Usare nel metodo**
```php
$stats = $this->getStatistics->execute($client);
```

4. **Testare in isolamento**
```php
test('get client statistics', function () {
    $client = Client::factory()->create();
    $stats = (new GetClientStatisticsAction())->execute($client);
    expect($stats)->toHaveKeys(['api_calls', 'last_access']);
});
```

### Aggiunta Nuovo Resource

1. Creare classe Resource
2. Utilizzare nei controller
3. Mantenere consistenza con altri resource

## Collegamenti Correlati

- [API Testing](./api-testing.md) - Come testare le API
- [Spatie Permission](./spatie-permission-passport.md) - Sistema permessi
- [Client-Owner Relationship](./client-owner-relationship.md) - Relazioni modelli
- [Code Quality](./code-quality.md) - Standard qualità codice

## Conclusioni

La nuova architettura garantisce:
- ✅ Codice più pulito e manutenibile
- ✅ Maggiore type safety e robustezza
- ✅ Facilità di testing e debugging
- ✅ Scalabilità per future funzionalità
- ✅ Zero breaking changes
- ✅ Conformità a standard industriali (PSR, SOLID)

Il refactoring è stato completato con successo mantenendo 100% di compatibilità backward e tutti i test passanti.

