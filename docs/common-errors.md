# Common Errors - Guida Rapida

Indice degli errori più comuni nel progetto e loro risoluzioni rapide.

---

## 🔐 OAuth / Autenticazione

### 1. "Client non ha un owner associato" (HTTP 401)

**Errore:**
```json
{
  "error": "Client non ha un owner associato"
}
```

**Causa:** Il client OAuth2 è stato creato senza `owner_id` e `owner_type`.

**Fix Rapido:**
```bash
php artisan tinker
DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,
    ]);
```

**Documentazione:** [`oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md)

---

### 2. "invalid_client" - Client authentication failed (HTTP 401)

**Errore:**
```json
{
  "error": "invalid_client",
  "error_description": "Client authentication failed"
}
```

**Possibili Cause:**
1. Client ID errato (non esiste nel database)
2. Client Secret errato (non corrisponde all'hash)
3. Client revocato (`revoked = true`)

**Fix:**
```bash
# Verifica client nel database
php artisan tinker
DB::table('oauth_clients')
    ->select('id', 'name', 'secret', 'revoked')
    ->get();

# Verifica se secret corrisponde
$client = DB::table('oauth_clients')->where('id', 'CLIENT_ID')->first();
password_verify('YOUR_PLAIN_SECRET', $client->secret);  // Deve essere true

# Se necessario, crea nuovo client
php artisan passport:client --client
```

---

### 3. "Unauthenticated" (HTTP 401)

**Errore:**
```json
{
  "message": "Unauthenticated"
}
```

**Cause Comuni:**
1. Token non inviato nell'header
2. Token scaduto
3. Token malformato
4. Middleware `auth:api` non applicato

**Fix:**
```bash
# Verifica header Authorization
curl -H "Authorization: Bearer YOUR_TOKEN" http://localhost:8000/api/test

# Ottieni nuovo token
php extras/get_token.php

# Verifica che il token sia valido
php artisan tinker
$token = \Laravel\Passport\Token::find('TOKEN_ID');
echo $token->expires_at;  // Verifica scadenza
```

---

## 🚫 Permessi / Policy

### 4. "Non hai il permesso di creare contatti per questo survey" (HTTP 403)

**Errore:**
```json
{
  "error": "Non hai il permesso di creare contatti per questo survey",
  "survey_id": 1,
  "your_user_id": 2,
  "survey_owner_user_id": 1
}
```

**Causa:** Stai tentando di modificare un survey che non ti appartiene.

**Fix:**
```bash
# Verifica ownership del survey
php artisan tinker
$survey = DB::table('surveys')->find(1);
echo "Client owner: {$survey->client_id}\n";

# Verifica client autenticato
$client = DB::table('oauth_clients')->where('id', 'YOUR-CLIENT-ID')->first();
echo "Your client: {$client->id}\n";

# Assegna survey al tuo client
DB::table('surveys')
    ->where('id', 1)
    ->update(['client_id' => 'YOUR-CLIENT-ID']);
```

---

### 5. "Non hai customers in comune con il survey" (HTTP 403)

**Errore:**
```json
{
  "error": "Non hai il permesso di creare contatti per questo survey",
  "your_customers": [],
  "survey_customers": ["ACME Inc", "Tech Corp"],
  "explanation": "Non hai customers in comune con il survey"
}
```

**Causa:** Il tuo user non ha access ai customers richiesti dal survey.

**Fix:**
```bash
php artisan tinker

# Verifica i tuoi customers
$user = User::find(1);
$userCustomers = DB::table('customer_user')
    ->where('user_id', 1)
    ->pluck('customer_id');
echo "Your customers: " . json_encode($userCustomers);

# Verifica customers del survey
$surveyCustomers = DB::table('customer_survey')
    ->where('survey_id', 1)
    ->pluck('customer_id');
echo "Survey customers: " . json_encode($surveyCustomers);

# Assegna customers al user
DB::table('customer_user')->insert([
    'user_id' => 1,
    'customer_id' => 1,  // ID del customer richiesto
    'created_at' => now(),
    'updated_at' => now(),
]);
```

---

## 🗄️ Database

### 6. "SQLSTATE[HY000]: General error: 1 no such table: oauth_clients"

**Causa:** Database non migrato.

**Fix:**
```bash
php artisan migrate
php artisan passport:install
```

---

### 7. "No query results for model [App\Models\Survey] 1"

**Errore:**
```json
{
  "message": "No query results for model [App\\Models\\Survey] 1"
}
```

**Causa:** Survey con ID specificato non esiste.

**Fix:**
```bash
# Verifica surveys esistenti
php artisan tinker
DB::table('surveys')->select('id', 'name')->get();

# Crea survey se necessario
php artisan db:seed --class=SurveySeeder

# Oppure crea manualmente
DB::table('surveys')->insert([
    'name' => 'Test Survey',
    'description' => 'Test',
    'client_id' => 'YOUR-CLIENT-ID',
    'status' => 'active',
    'created_at' => now(),
    'updated_at' => now(),
]);
```

---

## 🛣️ Route / Endpoint

### 8. "Route [api.test] not defined"

**Causa:** Route API non caricate.

**Fix:**
```php
// bootstrap/app.php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',  // ✅ Aggiungi questa riga
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
```

```bash
php artisan route:clear
php artisan route:list  # Verifica route API
```

---

### 9. "404 Not Found" su `/oauth/token`

**Causa:** Route Passport non registrate.

**Fix (Laravel Passport 13):**
```php
// config/auth.php
'guards' => [
    'api' => [
        'driver' => 'passport',  // ✅ Assicurati che sia 'passport'
        'provider' => 'users',
    ],
],
```

```bash
php artisan passport:install
php artisan route:list --path=oauth  # Verifica route OAuth
```

**NON usare** `Passport::routes()` in Passport 13 - sono auto-registrate.

---

## 🧪 Testing

### 10. "TokenMismatchException" nei Test

**Causa:** CSRF token non gestito nei test API.

**Fix:**
```php
// In Pest test
test('api endpoint works', function () {
    $client = Client::factory()->create();
    Passport::actingAsClient($client);
    
    $response = $this->withoutMiddleware(\App\Http\Middleware\VerifyCsrfToken::class)
        ->postJson('/api/endpoint', ['data' => 'value']);
    
    $response->assertOk();
});
```

---

### 11. "Class 'Database\Factories\ClientFactory' not found"

**Causa:** Factory Passport non disponibile direttamente.

**Fix:**
```php
// tests/Feature/ApiTest.php
use Laravel\Passport\Client;

// Non usare factory
// $client = Client::factory()->create();  ❌

// Crea manualmente
$client = Client::create([
    'owner_type' => User::class,
    'owner_id' => User::factory()->create()->id,
    'name' => 'Test Client',
    'secret' => Hash::make('secret'),
    'redirect_uris' => [],
    'grant_types' => ['client_credentials'],
    'revoked' => false,
]);
```

---

## 🔧 Configurazione

### 12. "APP_KEY missing"

**Errore:**
```
No application encryption key has been specified.
```

**Fix:**
```bash
php artisan key:generate
```

---

### 13. "Passport keys not found"

**Errore:**
```
openssl unable to open private key
```

**Fix:**
```bash
php artisan passport:keys --force
# oppure
php artisan passport:install --force
```

---

## 📦 Validazione

### 14. Validation Error (HTTP 422)

**Errore:**
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "survey_id": ["Il campo survey_id è obbligatorio"],
    "contacts": ["Il campo contacts è obbligatorio"]
  }
}
```

**Causa:** Dati mancanti o non validi nella richiesta.

**Fix:** Verifica il payload della richiesta:
```php
// Esempio corretto
{
  "survey_id": 1,
  "contacts": [
    {
      "name": "Mario Rossi",
      "email": "mario@example.com",
      "phone": "+39 123 456 7890"
    }
  ]
}
```

---

## 🔍 Debug Generale

### Comandi Utili per Debug

```bash
# Log in tempo reale
tail -f storage/logs/laravel.log

# Lista route
php artisan route:list

# Lista client OAuth
php artisan tinker
DB::table('oauth_clients')->get();

# Verifica configurazione
php artisan config:clear
php artisan config:cache

# Pulisci tutto
php artisan optimize:clear

# Info sul database
php artisan db:show
```

---

## 📚 Link Rapidi alla Documentazione

- [OAuth Client Owner Requirement](./oauth-client-owner-requirement.md) - Requisito owner nei client
- [API Testing](./api-testing.md) - Come testare le API
- [Survey Contacts API](./survey-contacts-api.md) - API survey e contatti
- [Client Owner Relationship](./client-owner-relationship.md) - Relazione polimorfica
- [Ownership Chain](./ownership-chain.md) - Catena di ownership

---

## 🆘 Quando Niente Funziona

```bash
# Reset completo (attenzione: perde dati!)
php artisan migrate:fresh
php artisan passport:install --force
php artisan db:seed

# Ricrea client OAuth
php artisan tinker
$user = User::first();
$clientRepo = app(\Laravel\Passport\ClientRepository::class);
$client = $clientRepo->create(
    userId: $user->id,
    name: 'Fresh Client',
    redirect: '',
    personalAccess: false,
    password: false,
    confidential: true
);
echo "Client ID: {$client->id}\n";
echo "Secret: {$client->secret}\n";
```

---

**Suggerimento:** Se incontri un errore non elencato qui, controlla sempre:
1. `storage/logs/laravel.log`
2. Output di `php artisan tinker` per query manuali
3. Response headers per info aggiuntive
