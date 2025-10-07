# passport 13

## panoramica
Passport 13 (per Laravel 11/12) registra automaticamente le proprie rotte OAuth2. Il metodo `Passport::routes()` è stato rimosso e non va invocato.

## configurazione minima
- Guard API in `config/auth.php`:
```php
'guards' => [
    'api' => [
        'driver' => 'passport',
        'provider' => 'users',
    ],
],
```
- Assicurarsi che `bootstrap/app.php` includa le route API:
```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```
- Non chiamare `Passport::routes()` in nessun Service Provider.

## rotte disponibili
Una volta installato Passport, vedrai in `php artisan route:list` rotte come:
- `oauth/authorize`
- `oauth/token`
- `oauth/token/refresh`
- `oauth/device/*`

## differenze dalle versioni precedenti
- RIMOSSO: `Passport::routes()`
- AUTO-REGISTRAZIONE: le rotte di Passport vengono caricate automaticamente

## troubleshooting
- Se non vedi `api/test`, verifica che `bootstrap/app.php` includa `api.php`
- Se l'autenticazione fallisce, verifica il guard `api` e genera i client:
```bash
php artisan passport:install
```

## link correlati
- `./api-testing.md`
- `./api-routes-problem.md`

