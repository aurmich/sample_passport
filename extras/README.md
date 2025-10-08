# 📦 Client Integration Examples - Multi-Language

Script di esempio per integrare l'API Survey/Contacts con autenticazione OAuth2 Client Credentials.

Disponibili in **3 linguaggi**: PHP, JavaScript (Node.js), Python.

---

## 🎯 Scopo

Questi script sono **template pronti all'uso** per i clienti che devono integrare l'API nei loro sistemi backend.

**Scenario**: Server-to-Server authentication (machine-to-machine)
**Grant Type**: OAuth2 Client Credentials

---

## 📋 File Disponibili

| File | Linguaggio | Requisiti |
|------|-----------|-----------|
| `create_survey_contacts.php` | PHP 8.2+ | cURL extension |
| `create_survey_contacts.js` | Node.js 18+ | Nessuno (fetch nativo) |
| `create_survey_contacts.py` | Python 3.10+ | `pip install requests` |

---

## 🚀 Quick Start

### 1️⃣ Ottieni Credenziali OAuth2

```bash
# Setup database e genera credenziali
php artisan migrate:fresh --seed
```

Output:
```
💡 Per usare lo script extras/:
   Client ID: 0199c296-68d8-710a-a65a-ff4d3e749e42
   Client Secret (plain): tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks
   📝 Credenziali salvate in: extras/.oauth-credentials
```

### 2️⃣ Configura lo Script

Scegli il linguaggio che preferisci e apri il file:

**PHP** (`create_survey_contacts.php`):
```php
$clientId = '0199c296-68d8-710a-a65a-ff4d3e749e42';  // Sostituisci
$clientSecret = 'tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks';  // Sostituisci
$baseUrl = 'http://127.0.0.1:8000';
$surveyId = 1;
```

**JavaScript** (`create_survey_contacts.js`):
```javascript
const CLIENT_ID = '0199c296-68d8-710a-a65a-ff4d3e749e42';  // Sostituisci
const CLIENT_SECRET = 'tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks';  // Sostituisci
const BASE_URL = 'http://127.0.0.1:8000';
const SURVEY_ID = 1;
```

**Python** (`create_survey_contacts.py`):
```python
CLIENT_ID = '0199c296-68d8-710a-a65a-ff4d3e749e42'  # Sostituisci
CLIENT_SECRET = 'tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks'  # Sostituisci
BASE_URL = 'http://127.0.0.1:8000'
SURVEY_ID = 1
```

### 3️⃣ Avvia Server API

```bash
php artisan serve
```

### 4️⃣ Esegui lo Script

**PHP**:
```bash
php extras/create_survey_contacts.php
```

**JavaScript (Node.js)**:
```bash
node extras/create_survey_contacts.js
```

**Python**:
```bash
# Prima installazione
pip install requests

# Esegui
python3 extras/create_survey_contacts.py
```

---

## 📊 Output Atteso

Tutti gli script producono output identico e colorato:

```
🔐 STEP 1: Ottenimento access token via Client Credentials
======================================================================
✅ Token ottenuto con successo!
   Token Type: Bearer
   Expires In: 31536000 secondi
   Access Token: eyJ0eXAiOiJKV1QiLCJhbGc...

📝 STEP 2: Creazione contatti per il survey
======================================================================
Survey ID: 1
Numero contatti: 3

✅ Contatti creati con successo!

Risposta server:
{
    "message": "Contatti creati con successo",
    "survey_id": 1,
    "contacts_created": 3,
    "contacts": [
        { "id": 1, "name": "Mario Rossi", "email": "mario.rossi@example.com" },
        { "id": 2, "name": "Luigi Verdi", "email": "luigi.verdi@example.com" },
        { "id": 3, "name": "Anna Bianchi", "email": "anna.bianchi@example.com" }
    ]
}
```

---

## 🔧 Personalizzazione

### Modificare i Contatti

Modifica l'array `$contacts` (PHP), `CONTACTS` (JS), o `CONTACTS` (Python):

**PHP**:
```php
$contacts = [
    [
        'name' => 'Nome Cognome',
        'email' => 'email@example.com',
        'phone' => '+39 123 456 7890',
        'data' => [
            'age' => 30,
            'city' => 'Roma'
        ]
    ],
    // ... altri contatti
];
```

**JavaScript**:
```javascript
const CONTACTS = [
    {
        name: 'Nome Cognome',
        email: 'email@example.com',
        phone: '+39 123 456 7890',
        data: {
            age: 30,
            city: 'Roma'
        }
    },
    // ... altri contatti
];
```

**Python**:
```python
CONTACTS = [
    {
        'name': 'Nome Cognome',
        'email': 'email@example.com',
        'phone': '+39 123 456 7890',
        'data': {
            'age': 30,
            'city': 'Roma'
        }
    },
    # ... altri contatti
]
```

### Cambiare Survey

Modifica la variabile `$surveyId` / `SURVEY_ID`:

```php
$surveyId = 2;  // PHP
```

```javascript
const SURVEY_ID = 2;  // JavaScript
```

```python
SURVEY_ID = 2  # Python
```

---

## 🔐 Gestione Credenziali

### File .oauth-credentials (Reference)

Il file `extras/.oauth-credentials` viene generato automaticamente dal seeder:

```ini
# OAuth Client Credentials (generato da ClientOAuthSeeder)
# Owner: Mario Rossi (mario@example.com)
CLIENT_ID=0199c296-68d8-710a-a65a-ff4d3e749e42
CLIENT_SECRET=tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks
BASE_URL=http://127.0.0.1:8000
```

**⚠️ Importante**: Questo file è solo per **reference**. Gli script NON leggono automaticamente da questo file - devi **copiare manualmente** i valori nel codice.

**Perché?** Gli script sono **template da distribuire ai clienti**, quindi devono essere self-contained con credenziali hardcoded da sostituire.

---

## 🧪 Test degli Script

### Verifica Prerequisiti

**PHP**:
```bash
php -v  # PHP 8.2+
php -m | grep curl  # cURL extension
```

**Node.js**:
```bash
node -v  # v18+
```

**Python**:
```bash
python3 --version  # 3.10+
pip list | grep requests  # requests library
```

### Test Completo

```bash
# 1. Setup
php artisan migrate:fresh --seed
php artisan serve &

# 2. Configura script (sostituisci CLIENT_ID e CLIENT_SECRET)
# 3. Testa tutti e 3

# PHP
php extras/create_survey_contacts.php

# JavaScript
node extras/create_survey_contacts.js

# Python
python3 extras/create_survey_contacts.py

# 4. Stop server
pkill -f "php artisan serve"
```

---

## 📚 Flusso OAuth2 Client Credentials

### 1. Richiesta Access Token

**Endpoint**: `POST /oauth/token`

**Parametri**:
```
grant_type: client_credentials
client_id: YOUR_CLIENT_ID
client_secret: YOUR_CLIENT_SECRET
scope: (vuoto)
```

**Risposta**:
```json
{
    "token_type": "Bearer",
    "expires_in": 31536000,
    "access_token": "eyJ0eXAiOiJKV1Q..."
}
```

### 2. Chiamata API Autenticata

**Endpoint**: `POST /api/surveys/contacts`

**Headers**:
```
Authorization: Bearer {access_token}
Content-Type: application/json
```

**Body**:
```json
{
    "survey_id": 1,
    "contacts": [
        {
            "name": "Mario Rossi",
            "email": "mario@example.com",
            "phone": "+39 123456789",
            "data": { "age": 35 }
        }
    ]
}
```

---

## 🐛 Troubleshooting

### Errore: "invalid_client"

**Causa**: CLIENT_ID o CLIENT_SECRET errati.

**Fix**: Verifica credenziali in `extras/.oauth-credentials` o rigenera:
```bash
php artisan migrate:fresh --seed
```

### Errore: "Survey non trovato"

**Causa**: `survey_id` non esiste nel database.

**Fix**: Verifica surveys disponibili:
```bash
php artisan tinker
>>> DB::table('surveys')->select('id', 'name')->get()
```

### Errore: "Non hai il permesso"

**Causa**: Il client OAuth non ha accesso al survey.

**Fix**: Verifica ownership (vedi [docs/ownership-chain.md](../docs/ownership-chain.md))

### Errore Python: "ModuleNotFoundError: No module named 'requests'"

**Fix**:
```bash
pip install requests
# oppure
pip3 install requests
```

### Errore Node.js: "fetch is not defined"

**Causa**: Node.js < 18

**Fix**: Aggiorna Node.js:
```bash
node -v  # Deve essere >= 18.0.0
```

---

## 📖 Documentazione Correlata

- [docs/INSTALLATION.md](../docs/INSTALLATION.md) - Setup automatico completo
- [docs/api-testing.md](../docs/api-testing.md) - Test API dettagliato
- [docs/survey-contacts-api.md](../docs/survey-contacts-api.md) - Documentazione API
- [docs/oauth-client-owner-requirement.md](../docs/oauth-client-owner-requirement.md) - Requisiti OAuth

---

## 💡 Best Practices

### Per Sviluppatori

1. **Non committare credenziali reali** - Usa sempre placeholder
2. **Validare input** - Controlla sempre email, phone, ecc.
3. **Gestire errori** - Implementa retry logic per timeout
4. **Logging** - Logga richieste/risposte per debug

### Per Produzione

1. **Environment Variables** - Mai hardcodare credenziali in produzione
2. **HTTPS** - Usa sempre HTTPS per API calls
3. **Token Caching** - Riusa access token fino a scadenza
4. **Rate Limiting** - Implementa rate limiting lato client

---

## 🎓 Esempi Integrazione

### PHP (con Environment Variables)

```php
$clientId = getenv('OAUTH_CLIENT_ID');
$clientSecret = getenv('OAUTH_CLIENT_SECRET');

if (!$clientId || !$clientSecret) {
    throw new Exception('Missing OAuth credentials');
}
```

### JavaScript (con dotenv)

```javascript
import 'dotenv/config';

const CLIENT_ID = process.env.OAUTH_CLIENT_ID;
const CLIENT_SECRET = process.env.OAUTH_CLIENT_SECRET;

if (!CLIENT_ID || !CLIENT_SECRET) {
    throw new Error('Missing OAuth credentials');
}
```

### Python (con python-dotenv)

```python
import os
from dotenv import load_dotenv

load_dotenv()

CLIENT_ID = os.getenv('OAUTH_CLIENT_ID')
CLIENT_SECRET = os.getenv('OAUTH_CLIENT_SECRET')

if not CLIENT_ID or not CLIENT_SECRET:
    raise ValueError('Missing OAuth credentials')
```

---

**Versione**: 1.0
**Data**: 2025-10-08
**Linguaggi Supportati**: PHP, JavaScript (Node.js), Python
