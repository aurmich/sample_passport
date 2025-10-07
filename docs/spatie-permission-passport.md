# spatie permission + passport (client credentials)

Questa guida spiega come usare `spatie/laravel-permission` per assegnare ruoli/permessi ai Client OAuth2 (Client Credentials) di Laravel Passport 13.

Riferimento: [Spatie - Passport Client Credentials Grant usage](https://spatie.be/docs/laravel-permission/v6/basic-usage/passport)

## prerequisiti
- Laravel 11/12, Passport 13
- `spatie/laravel-permission` installato e configurato (migrazioni e config)
- Passport installato con client credentials

## estendere il modello Client
Serve un modello `Client` che estende quello di Passport, aggiungendo i trait di Spatie e un guard name coerente (`api`).

Esempio:
```php
use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Laravel\Passport\Client as BaseClient;
use Spatie\Permission\Traits\HasRoles;

class Client extends BaseClient implements AuthorizableContract
{
    use HasRoles;
    use Authorizable;

    public $guard_name = 'api';
    // oppure public function guardName() { return 'api'; }
}
```
Quindi in un service provider (es. `AuthServiceProvider`) registrare:
```php
Passport::useClientModel(\App\Models\Client::class);
```

## middleware
- Usare SOLO il middleware `client` (alias di `Laravel\Passport\Http\Middleware\CheckToken` in Passport 13) sulle route per i client credentials.
- NON usare `auth:api` in combinazione con client credentials.

## config spatie
Nel file `config/permission.php`:
```php
'use_passport_client_credentials' => true,
```
Questo abilita i controlli dei permessi sui Client OAuth.

## uso tipico
- Assegna ruoli/permessi a `Client` (es. tramite seeder/admin UI)
- Proteggi le route con permission middleware di Spatie, ad esempio:
```php
Route::middleware(['client', 'permission:invoices.read'])->get('/invoices', ...);
```

## demo in questo progetto
- Aggiungiamo una rotta di diagnostica `/api/perm-ping` protetta da `client`
- In futuro, quando Spatie sarà configurato, potremo aggiungere `permission:perm-ping` per richiedere uno specifico permesso al client

## note
- I client in Passport 13 sono identificati da UUID
- Assicurati che i client siano creati con grant `client_credentials`
- Le secret sono hashate per default (visibili solo alla creazione)
