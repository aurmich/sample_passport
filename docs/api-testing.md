# Test delle API - PassportTest

## Endpoint API Disponibili

### 1. Endpoint di Test
- **URL**: `GET /api/test`
- **Autenticazione**: Richiesta (OAuth2)
- **Middleware**: `auth:api`
- **Risposta**: Informazioni su client e utente autenticato

### 2. Endpoint OAuth2 Passport (auto-registrati in Passport 13)
- **Autorizzazione**: `GET /oauth/authorize`
- **Token**: `POST /oauth/token`
- **Refresh Token**: `POST /oauth/token/refresh`
- **Device Code**: `POST /oauth/device/code`

## Test dell'Endpoint API

### Test Senza Autenticazione
```bash
curl -X GET http://localhost:8000/api/test
```
**Risposta attesa**: `401 Unauthorized`

### Test Con Autenticazione OAuth2
1. **Ottenere Token**:
```bash
curl -X POST http://localhost:8000/oauth/token \
  -H "Content-Type: application/json" \
  -d '{
    "grant_type": "client_credentials",
    "client_id": "your-client-id",
    "client_secret": "your-client-secret"
  }'
```

2. **Utilizzare Token**:
```bash
curl -X GET http://localhost:8000/api/test \
  -H "Authorization: Bearer your-access-token"
```

**Risposta attesa**:
```json
{
  "client": {
    "id": 1,
    "name": "Client Name"
  },
  "user": null
}
```

## Configurazione Client OAuth2

### Creare Client di Test

#### ⚠️ IMPORTANTE: Client con Owner

Molte API richiedono che il client abbia un **owner** associato. Il comando standard crea client SENZA owner:

```bash
# ❌ Crea client SENZA owner (potrebbe dare errore nelle API)
php artisan passport:client --client
```

**Soluzione Raccomandata:**

**Metodo 1: Assegnare owner dopo creazione**
```bash
# 1. Crea il client
php artisan passport:client --client

# Output:
# Client ID: 0199c091-2308-71ff-811a-747f2410b71c
# Client Secret: cOEUPSSGtEJDF5tAwvyudjiyf6ZJNFGrzJ3XVAhS

# 2. Assegna un owner via tinker
php artisan tinker

# In tinker:
DB::table('oauth_clients')
    ->where('id', '0199c091-2308-71ff-811a-747f2410b71c')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,  // ID dell'utente proprietario
    ]);
exit
```

**Metodo 2: Creare client via codice (con owner)**
```bash
php artisan tinker

# In tinker:
$clientRepo = app(\Laravel\Passport\ClientRepository::class);
$client = $clientRepo->create(
    userId: 1,  // ✅ Owner ID
    name: 'Test Client',
    redirect: '',
    personalAccess: false,
    password: false,
    confidential: true
);

echo "Client ID: {$client->id}\n";
echo "Secret: {$client->secret}\n";
exit
```

**Verifica che il client abbia owner:**
```bash
php artisan tinker

$client = DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID')
    ->first();
    
echo "Owner Type: " . ($client->owner_type ?? 'NULL') . "\n";
echo "Owner ID: " . ($client->owner_id ?? 'NULL') . "\n";
```

Vedi: [`docs/oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md) per dettagli completi.

### Lista Client Esistenti
```bash
php artisan passport:client
```

## Struttura Risposta API

### Endpoint `/api/test`
```json
{
  "client": {
    "id": 1,
    "name": "Client Name"
  },
  "user": null
}
```

**Note**:
- `client`: Informazioni del client OAuth2 autenticato
- `user`: Sarà `null` per il client credentials grant

## Troubleshooting

### Errore: "Client non ha un owner associato" (HTTP 401)

**Problema:**
```json
{
  "error": "Client non ha un owner associato"
}
```

**Causa:** Il client OAuth2 non ha un owner (`owner_id` e `owner_type` sono NULL).

**Soluzione:**
```bash
php artisan tinker

# Assegna owner al client
DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,  # ID utente esistente
    ]);
exit

# Ri-testa l'API
php extras/create_survey_contacts.php
```

**Prevenzione:** Usa sempre il metodo che crea client con owner (vedi sezione precedente).

Documentazione: [`docs/oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md)

---

### Errore: "invalid_client" (HTTP 401)

**Problema:**
```json
{
  "error": "invalid_client",
  "error_description": "Client authentication failed"
}
```

**Possibili cause:**
1. **Client ID errato** - Non esiste nel database
2. **Client Secret errato** - Non corrisponde all'hash nel database
3. **Client revocato** - Il campo `revoked` è `true`

**Verifica client nel database:**
```bash
php artisan tinker

# Lista tutti i client
DB::table('oauth_clients')
    ->select('id', 'name', 'revoked')
    ->get();

# Verifica secret (con plain text da testare)
$client = DB::table('oauth_clients')->where('id', 'CLIENT_ID')->first();
password_verify('YOUR_PLAIN_SECRET', $client->secret);  // Deve essere true
```

**Soluzione:** Crea un nuovo client con credenziali corrette.

---

### Route Non Trovate
- Verificare che `bootstrap/app.php` includa `api: __DIR__.'/../routes/api.php'`
- Eseguire `php artisan route:clear`

### Errori di Autenticazione Generici
- Verificare che il client OAuth2 sia configurato correttamente
- Controllare che il token sia valido e non scaduto
- Verificare che il middleware `auth:api` sia applicato

### Errori Passport
- Verificare che sia presente una APP_KEY (`php artisan key:generate`)
- Generare le chiavi di Passport se mancanti (`php artisan passport:install`)
- Creare un client "Client Credentials" e conservare ID/SECRET
- Controllare la configurazione del database
- Verificare che le chiavi di crittografia siano generate

## Script extras/get_token.php

Prerequisiti:
- Server attivo (es. `php artisan serve`)
- APP_KEY generata: `php artisan key:generate`
- Chiavi Passport e client: `php artisan passport:install` oppure `php artisan passport:client --client`

Uso:
```bash
# via variabili d'ambiente
PASSPORT_CLIENT_ID=3 PASSPORT_CLIENT_SECRET=xxxx APP_URL=http://127.0.0.1:8000 php extras/get_token.php

# via argomenti: php extras/get_token.php <client_id> <client_secret> [base_url]
php extras/get_token.php 3 xxxxxx http://127.0.0.1:8000
```

## Comandi Utili

```bash
# Lista route
php artisan route:list

# Pulisci cache route
php artisan route:clear

# Ottenere token via script di esempio
php extras/get_token.php

# Chiamare endpoint protetto con Bearer token
php extras/call_api.php

# Genera chiavi Passport
php artisan passport:keys

# Installa Passport
php artisan passport:install

# Crea client
php artisan passport:client
```

## Note di Sicurezza

- Le API richiedono sempre autenticazione OAuth2
- I token hanno scadenza configurabile
- Utilizzare HTTPS in produzione
- Implementare rate limiting per le API
- Validare sempre gli input delle API
