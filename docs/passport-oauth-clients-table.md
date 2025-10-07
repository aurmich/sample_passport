# Laravel Passport - Tabella `oauth_clients`

## Panoramica

La tabella `oauth_clients` è creata automaticamente da Laravel Passport e contiene tutte le applicazioni client OAuth2 registrate che possono richiedere access token al server.

## Struttura Tabella

```sql
CREATE TABLE oauth_clients (
    id                  BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    user_id             BIGINT UNSIGNED NULL,
    name                VARCHAR(255) NOT NULL,
    secret              VARCHAR(100) NULL,
    provider            VARCHAR(255) NULL,
    redirect            TEXT NOT NULL,
    personal_access_client BOOLEAN NOT NULL DEFAULT 0,
    password_client     BOOLEAN NOT NULL DEFAULT 0,
    revoked             BOOLEAN NOT NULL DEFAULT 0,
    created_at          TIMESTAMP NULL,
    updated_at          TIMESTAMP NULL
);
```

## Colonne e Loro Utilizzo

### `id` (BIGINT UNSIGNED)
- **Chiave primaria** della tabella
- Identificatore univoco del client OAuth2
- Auto-incrementale
- Usato nelle richieste token come `client_id`

### `user_id` (BIGINT UNSIGNED, NULL)
- Riferimento all'utente proprietario del client
- **NULL** per client di sistema/machine-to-machine
- **Valorizzato** per client personali associati a un utente
- Foreign key verso la tabella `users`

### `name` (VARCHAR(255))
- Nome descrittivo del client
- Es: "Mobile App iOS", "Dashboard Admin", "API Integration"
- **Obbligatorio**
- Visibile negli scopi di autorizzazione

### `secret` (VARCHAR(100), NULL)
- **Client Secret** per autenticazione confidenziale
- Usato con `client_id` per ottenere access token
- **NULL** per client pubblici (SPA, mobile app)
- **Hash** per client confidenziali (server-side)
- Deve essere mantenuto segreto!

### `provider` (VARCHAR(255), NULL)
- Provider personalizzato per grant types specifici
- Generalmente **NULL** per grant standard
- Usato per custom grant types

### `redirect` (TEXT)
- URL di redirect autorizzati (JSON array)
- Es: `["http://localhost:3000/callback","https://app.example.com/auth"]`
- Deve corrispondere esattamente all'URL nella richiesta OAuth
- Più URL possono essere specificati come array JSON
- **Obbligatorio** anche se vuoto (`[]`)

### `personal_access_client` (BOOLEAN)
- `true` (1): Client usato per Personal Access Tokens
- `false` (0): Client OAuth standard
- PAT bypassa il flow di autorizzazione
- Creato con `php artisan passport:client --personal`

### `password_client` (BOOLEAN)
- `true` (1): Client usato per Password Grant
- `false` (0): Altri grant types
- Password Grant permette login con username/password
- **Deprecato** in OAuth 2.1 - usare PKCE invece
- Creato con `php artisan passport:client --password`

### `revoked` (BOOLEAN)
- `true` (1): Client revocato, non può più richiedere token
- `false` (0): Client attivo
- I token esistenti rimangono validi fino alla scadenza
- Utile per disabilitare client compromessi

### `created_at` / `updated_at` (TIMESTAMP)
- Timestamp Laravel standard
- Gestiti automaticamente da Eloquent

## Tipi di Client

### 1. Client Credentials Grant (Machine-to-Machine)
```php
[
    'user_id' => null,
    'name' => 'API Integration',
    'secret' => 'generated_secret',
    'redirect_uris' => [],
    'grant_types' => ['client_credentials'],
    'personal_access_client' => false,
    'password_client' => false,
    'revoked' => false
]
```
**Uso**: Server-to-server, cron jobs, microservizi

### 2. Authorization Code Grant (Web App)
```php
[
    'user_id' => null,
    'name' => 'Web Dashboard',
    'secret' => 'generated_secret',
    'redirect' => '["https://dashboard.app/callback"]',
    'personal_access_client' => false,
    'password_client' => false,
    'revoked' => false
]
```
**Uso**: Applicazioni web tradizionali con backend

### 3. Personal Access Client
```php
[
    'user_id' => null,
    'name' => 'Personal Access Client',
    'secret' => null,
    'redirect' => '["http://localhost"]',
    'personal_access_client' => true,
    'password_client' => false,
    'revoked' => false
]
```
**Uso**: Generazione token personali per utenti, CLI, testing

### 4. Password Grant Client (Deprecated)
```php
[
    'user_id' => null,
    'name' => 'Password Grant Client',
    'secret' => 'generated_secret',
    'redirect' => '["http://localhost"]',
    'personal_access_client' => false,
    'password_client' => true,
    'revoked' => false
]
```
**Uso**: First-party apps (sconsigliato, meglio PKCE)

## Estensione con Spatie Permission

Nel nostro progetto, il model `Client` è esteso con **Spatie Laravel Permission**:

```php
class Client extends BaseClient implements Authorizable
{
    use HasRoles;

    public $guard_name = 'api';
}
```

Questo permette di:
- Assegnare ruoli ai client: `$client->assignRole('admin-client')`
- Assegnare permessi: `$client->givePermissionTo('api.read')`
- Verificare autorizzazioni: `$client->can('api.write')`

## Comandi Utili

```bash
# Creare nuovo client (interattivo)
php artisan passport:client

# Client credentials grant
php artisan passport:client --client

# Personal access client
php artisan passport:client --personal

# Password grant client
php artisan passport:client --password

# Listare tutti i client
php artisan tinker
>>> App\Models\Client::all();
```

## Sicurezza

### Best Practices:
1. ✅ **Mai** committare client secrets in version control
2. ✅ Ruotare i secrets periodicamente
3. ✅ Usare `revoked=true` invece di eliminare record
4. ✅ Validare redirect URI esattamente
5. ✅ Limitare permessi con Spatie Permission
6. ✅ Monitorare client revocati

### Evitare:
- ❌ Esporre secrets in frontend
- ❌ Usare stesso secret per ambienti diversi
- ❌ Password Grant per third-party apps
- ❌ Redirect URI wildcards (`*.example.com`)

## Migration

Il file di migration si trova in:
```
vendor/laravel/passport/database/migrations/2016_06_01_000001_create_oauth_auth_codes_table.php
```

Viene eseguito automaticamente con:
```bash
php artisan migrate
# oppure
php artisan passport:install
```

## Relazioni Database

```
users (1) -----> (N) oauth_clients
  ↓
oauth_access_tokens
```

Un utente può avere molti client, ogni client può generare molti access token.

## Riferimenti

- [Laravel Passport Documentation](https://laravel.com/docs/passport)
- [OAuth 2.0 RFC 6749](https://tools.ietf.org/html/rfc6749)
- [Spatie Laravel Permission](https://spatie.be/docs/laravel-permission)
