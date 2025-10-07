# Problema Route API - Analisi e Soluzione

## Descrizione del Problema
Le route API definite in `routes/api.php` non vengono caricate da Laravel e non appaiono nell'output di `php artisan route:list`.

## Analisi Tecnica

### File Coinvolti
1. **`routes/api.php`** - Contiene le definizioni delle route API
2. **`bootstrap/app.php`** - Configurazione delle route in Laravel 11
3. **`app/Providers/AppServiceProvider.php`** - Service provider con route Passport commentate

### Causa Principale
In Laravel 11, la configurazione delle route è stata modificata. Il file `bootstrap/app.php` utilizza il metodo `withRouting()` che per default carica solo le route web, non quelle API.

### Codice Problematico
```php
// bootstrap/app.php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // MANCA: api: __DIR__.'/../routes/api.php'
```

### Route API Definite
```php
// routes/api.php
Route::middleware('auth:api')->get('/test', function (Illuminate\Http\Request $request) {
    $client = $request->user('client');
    return [
        'client' => $client?->only(['id','name']),
        'user' => $request->user(),
    ];
});
```

## Soluzione Implementata

### 1. Abilitare Route API
Modificare `bootstrap/app.php` per includere le route API:

```php
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',  // AGGIUNTO
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
```

### 2. Abilitare Route Passport
In Laravel Passport 13.2, le route vengono registrate automaticamente. Non è necessario chiamare `Passport::routes()`:

```php
public function boot(): void
{
    // Passport routes are automatically registered in Laravel Passport 13.2
    // No need to call Passport::routes() anymore
}
```

## Verifica della Soluzione
Dopo l'implementazione, eseguire:
```bash
php artisan route:list
```

Dovrebbero apparire:
- Route API: `GET|HEAD api/test`
- Route Passport: `oauth/*` (tutte le route OAuth2)
- Route Web: `GET|HEAD /`

## Impatto Architetturale
- Le route API saranno accessibili con prefisso `/api/`
- L'autenticazione OAuth2 sarà completamente funzionale
- I client OAuth2 potranno autenticarsi tramite Passport

## Test di Funzionamento
1. **Test Route API**: `GET /api/test` (richiede autenticazione)
2. **Test OAuth2**: Endpoint di autorizzazione e token
3. **Test Autenticazione**: Verifica middleware `auth:api`

## Note di Sicurezza
- Le route API utilizzano middleware `auth:api`
- L'autenticazione è gestita tramite OAuth2
- I client devono fornire token valido per accedere alle API

## Riferimenti
- [Laravel 11 Routing](https://laravel.com/docs/11.x/routing)
- [Laravel Passport](https://laravel.com/docs/11.x/passport)
- [OAuth2 Authentication](https://oauth.net/2/)
