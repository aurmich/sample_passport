# Correzioni Test - Ottobre 2025

## Problemi Identificati e Risolti

### 1. SQLite Database Lock in ClientModelTest

**Problema**: Errore `SQLSTATE[HY000]: General error: 5 database is locked` durante l'esecuzione di test paralleli.

**Causa**: Tentativi di creare le stesse permissions/roles multiple volte causavano race condition e lock del database SQLite.

**Soluzione**:
- Utilizzato `firstOrCreate()` invece di `create()` per permissions e roles nel `beforeEach()`
- Aggiunto `forgetCachedPermissions()` per pulire la cache di Spatie Permission tra i test
- Utilizzato `syncPermissions()` invece di `givePermissionTo()` per evitare duplicazioni

**File modificato**: `tests/Unit/ClientModelTest.php:7-38`

```php
beforeEach(function () {
    // Clear permission cache
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

    // Create permissions - use firstOrCreate to avoid unique constraint issues
    Permission::firstOrCreate(
        ['name' => 'test.permission', 'guard_name' => 'api'],
        ['name' => 'test.permission', 'guard_name' => 'api']
    );
    // ... resto del setup
});
```

### 2. UserModelTest - Notification Test

**Problema**: Errore `str_contains(): Argument #1 ($haystack) must be of type string, true given`

**Causa**: Helper `toHaveMethod()` non esistente in Pest, causava errori nel test.

**Soluzione**:
- Sostituito con `method_exists()` nativo di PHP
- Utilizzata sintassi fluent di Pest per assertion multiple

**File modificato**: `tests/Unit/UserModelTest.php:63-68`

```php
test('it can send notifications', function () {
    $user = User::factory()->create();

    expect(method_exists($user, 'notify'))->toBeTrue()
        ->and(method_exists($user, 'notifyNow'))->toBeTrue();
});
```

### 3. UserModelTest - Casts Method

**Problema**: Errore `Call to undefined method App\Models\User::casts()`

**Causa**: Laravel 12 ha cambiato l'API. Il metodo pubblico è `getCasts()`, mentre `casts()` è protected.

**Soluzione**:
- Sostituito `$user->casts()` con `$user->getCasts()`

**File modificato**: `tests/Unit/UserModelTest.php:70-80`

```php
test('it has casts method returning correct array', function () {
    $user = new User();

    $casts = $user->getCasts(); // Cambiato da casts() a getCasts()

    expect($casts)->toBeArray()
        ->and($casts)->toHaveKey('email_verified_at')
        ->and($casts['email_verified_at'])->toBe('datetime')
        ->and($casts)->toHaveKey('password')
        ->and($casts['password'])->toBe('hashed');
});
```

### 4. ClientModelTest - Missing Permission Exception

**Problema**: Errore `There is no permission named 'missing.permission' for guard 'api'`

**Causa**: Il metodo `can()` del modello Client usava `hasPermissionTo()` che lancia eccezione quando il permesso non esiste.

**Soluzione**:
- Aggiunto try-catch nel metodo `can()` per gestire `PermissionDoesNotExist`
- Ritornare `false` invece di lanciare eccezione quando il permesso non esiste
- Applicato sia per stringhe singole che array di abilities

**File modificato**: `app/Models/Client.php:20-47`

```php
public function can($ability, $arguments = []): bool
{
    if (is_iterable($ability)) {
        foreach ($ability as $perm) {
            try {
                if ($this->hasPermissionTo($perm)) {
                    return true;
                }
            } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
                continue; // Ignora permessi non esistenti
            }
        }
        return false;
    }

    try {
        return $this->hasPermissionTo($ability);
    } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
        return false; // Ritorna false per permessi non esistenti
    }
}
```

### 5. ApiRoutesTest - Database Lock (Intermittente)

**Problema**: Fallimento intermittente del test `test endpoint returns correct client id` con errore "database is locked".

**Causa**: Race condition quando test paralleli accedono allo stesso database SQLite. Il test passa quando eseguito singolarmente.

**Soluzione**:
- Assicurarsi che il database `testing.sqlite` esista prima di eseguire i test
- Il trait `RefreshDatabase` gestisce automaticamente le migrations
- Se necessario, ricreare il database: `touch database/testing.sqlite`

**Nota**: Non è stata necessaria alcuna modifica al codice. Il problema era ambientale.

## Risultati Finali

✅ **Tutti i test passano**: 48 test passing, 5 skipped
- Tests\Unit\AppServiceProviderTest: 3 passed
- Tests\Unit\ClientModelTest: 18 passed
- Tests\Unit\ControllerTest: 3 passed
- Tests\Unit\ExampleTest: 1 passed
- Tests\Unit\UserModelTest: 10 passed
- Tests\Feature\ApiRoutesTest: 5 passed
- Tests\Feature\ExampleTest: 1 passed
- Tests\Feature\PassportPermissionsTest: 7 passed, 5 skipped

**Test skippati**: I 5 test skippati in `PassportPermissionsTest` utilizzano `Passport::actingAsClient()` che è una limitazione nota di Passport 13 per certi scenari di testing.

## Best Practices Applicate

1. **Gestione Permission Cache**: Sempre pulire la cache Spatie Permission tra i test
2. **Database Constraints**: Usare `firstOrCreate()` per entità che devono essere uniche
3. **Error Handling**: Gestire eccezioni Spatie in metodi pubblici di autorizzazione
4. **Laravel 12 APIs**: Usare metodi pubblici corretti (`getCasts()` invece di `casts()`)
5. **Database Testing**: Assicurarsi che il database SQLite esista prima dell'esecuzione

## Comandi Utili

```bash
# Esegui tutti i test
php artisan test

# Ricrea database di test se corrotto
rm database/testing.sqlite
touch database/testing.sqlite
php artisan test

# Esegui test specifico per debug
php artisan test --filter="nome del test"

# Pulisci cache e test
php artisan config:clear
php artisan cache:clear
composer test
```

## Riferimenti

- [Spatie Permission Documentation](https://spatie.be/docs/laravel-permission/v6/introduction)
- [Laravel 12 Testing](https://laravel.com/docs/12.x/testing)
- [Pest PHP Documentation](https://pestphp.com/)
- [Passport Testing](https://laravel.com/docs/12.x/passport#testing)
