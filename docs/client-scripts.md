# 🚀 Script di Test per API Survey/Contacts

Documentazione completa per gli script client di test disponibili in `extras/`.

**Principi**: DRY, KISS, SOLID - File unici con credenziali hardcoded, pronti per essere replicati in altri linguaggi.

---

## 📋 Script Disponibili

Il progetto include **3 script di test** per l'API Survey/Contacts, in diversi linguaggi:

| Script | Linguaggio | Requisiti | Stato |
|--------|-----------|-----------|-------|
| `create_survey_contacts.php` | PHP 8.2+ | Nessuno (cURL built-in) | ✅ Pronto |
| `create_survey_contacts.py` | Python 3.12+ | requests | ✅ Pronto |
| `create_survey_contacts.js` | Node.js 18+ | Nessuno (fetch built-in) | ✅ Pronto |

**Tutti gli script** sono file unici standalone con credenziali hardcoded - basta copiare ed eseguire!

---

## ⚡ Quick Start

### 1. Sostituisci Credenziali

Apri lo script nel tuo linguaggio preferito e modifica le credenziali OAuth:

```php
// PHP
const CLIENT_ID = '0199c4b4-1c58-71ee-bdcd-a722cd52f45c';
const CLIENT_SECRET = 'bADz2nOndPukIKeKEHzfXLC3hx140yyPrjC0lRYd';
```

```python
# Python
CONFIG = {
    'CLIENT_ID': '0199c4b4-1c58-71ee-bdcd-a722cd52f45c',
    'CLIENT_SECRET': 'bADz2nOndPukIKeKEHzfXLC3hx140yyPrjC0lRYd',
}
```

```javascript
// Node.js
const CONFIG = {
    CLIENT_ID: '0199c4b4-1c58-71ee-bdcd-a722cd52f45c',
    CLIENT_SECRET: 'bADz2nOndPukIKeKEHzfXLC3hx140yyPrjC0lRYd',
};
```

### 2. Esegui Script

```bash
# PHP
php extras/create_survey_contacts.php

# Python
python3 extras/create_survey_contacts.py

# Node.js
node extras/create_survey_contacts.js
```

**Output Atteso (Tutti):**
```
🚀 Survey Contacts API Integration
Client ID: 0199c4b4-1c58-71ee-b...
Base URL: http://127.0.0.1:8000

🔐 STEP 1: Ottenimento Access Token
======================================================================
✅ Token ottenuto
   Type: Bearer
   Expires: 31536000s
   Token: eyJ0eXAiOiJKV1QiLCJhbGc...

📝 STEP 2: Creazione Contatti
======================================================================
Survey ID: 1
Contatti: 3

✅ Contatti creati con successo!
```

---

## 🎯 Filosofia: KISS & DRY

### File Unico Standalone

- ✅ **Un solo file** per linguaggio - facile da distribuire
- ✅ **Credenziali hardcoded** - nessuna dipendenza esterna
- ✅ **Zero configurazione** - pronto all'uso
- ✅ **Facilmente replicabile** - template per altri linguaggi

### Principi SOLID

- **Single Responsibility**: Funzioni dedicate per HTTP, output, business logic
- **Open/Closed**: Handler pattern per gestione risposte
- **Liskov Substitution**: Interfacce consistenti tra linguaggi
- **Interface Segregation**: Funzioni piccole e specifiche
- **Dependency Inversion**: Astrazione HTTP tramite funzioni wrapper

### Robustezza

- ✅ Error handling completo per ogni scenario HTTP
- ✅ Gestione graceful di errori network/parsing
- ✅ Output colorato per migliorare UX
- ✅ Validazione input e risposte

---

## 📦 Script PHP

### Caratteristiche

- ✅ File unico (~230 righe)
- ✅ Credenziali hardcoded in costanti
- ✅ Type-safe con `declare(strict_types=1)`
- ✅ Pattern `match()` per gestione risposte
- ✅ Error handling con try/catch
- ✅ Output colorato terminale
- ✅ DocBlocks PHPStan-compliant

### Esecuzione

```bash
php extras/create_survey_contacts.php
```

### Struttura Codice

```php
// Configurazione hardcoded
const CLIENT_ID = '...';
const CLIENT_SECRET = '...';
const BASE_URL = 'http://127.0.0.1:8000';
const SURVEY_ID = 1;

// HTTP client DRY
function http_post(string $url, array $data, ?string $token, bool $json): array;

// Terminal output KISS
function out(string $message, string $color = ''): void;

// Business logic (Single Responsibility)
function get_access_token(): string;
function create_survey_contacts(string $token): void;

// Response handlers (Open/Closed Principle)
function handle_success(array $data): void;
function handle_forbidden(array $data): void;
function handle_not_found(): void;
function handle_validation_error(array $data): void;
```

---

## 🐍 Script Python

### Caratteristiche

- ✅ File unico (~225 righe)
- ✅ Credenziali in dictionary CONFIG
- ✅ Type hints (PEP 484)
- ✅ Classe HttpResponse per incapsulamento
- ✅ Lambda handler pattern
- ✅ Output colorato terminale
- ✅ f-strings per leggibilità

### Installazione Dipendenze

```bash
pip3 install requests
```

### Esecuzione

```bash
python3 extras/create_survey_contacts.py
```

### Struttura Codice

```python
# Configurazione hardcoded
CONFIG = {
    'CLIENT_ID': '...',
    'CLIENT_SECRET': '...',
    'BASE_URL': 'http://127.0.0.1:8000',
    'SURVEY_ID': 1,
}

# HTTP Response container (SOLID)
class HttpResponse:
    def __init__(self, status: int, body: str): ...

# HTTP client DRY
def http_post(url: str, data: dict, token: str, is_json: bool) -> HttpResponse:

# Terminal output KISS
def out(message: str, color: str = '') -> None:

# Business logic (Single Responsibility)
def get_access_token() -> str:
def create_survey_contacts(token: str) -> None:

# Response handlers (Open/Closed Principle)
def handle_success(data: dict) -> None:
def handle_forbidden(data: dict) -> None:
...
```

---

## 🟢 Script Node.js

### Caratteristiche

- ✅ File unico (~220 righe)
- ✅ Credenziali in oggetto CONFIG
- ✅ Native Fetch API (Node 18+)
- ✅ Async/await moderno
- ✅ Handler pattern con oggetto
- ✅ Output colorato terminale
- ✅ JSDoc comments

### Esecuzione

```bash
node extras/create_survey_contacts.js
```

### Struttura Codice

```javascript
// Configurazione hardcoded
const CONFIG = {
    CLIENT_ID: '...',
    CLIENT_SECRET: '...',
    BASE_URL: 'http://127.0.0.1:8000',
    SURVEY_ID: 1,
};

// HTTP client DRY
async function httpPost(url, data, token, isJson) { ... }

// Terminal output KISS
function out(message, color = '') { ... }

// Business logic (Single Responsibility)
async function getAccessToken() { ... }
async function createSurveyContacts(token) { ... }

// Response handlers (Open/Closed Principle)
function handleSuccess(data) { ... }
function handleForbidden(data) { ... }
...
```

---

## 📊 Confronto Script

| Caratteristica | PHP | Python | Node.js |
|---------------|-----|--------|---------|
| **Setup richiesto** | Nessuno | pip install requests | Nessuno (Node 18+) |
| **Dipendenze runtime** | cURL (built-in) | requests | fetch (built-in) |
| **Linee codice** | ~230 | ~225 | ~220 |
| **Type safety** | ✅ strict_types | ✅ type hints | ❌ JavaScript |
| **Pattern matching** | ✅ match() | ✅ lambda dict | ✅ object lookup |
| **Error handling** | try/catch | try/except | try/catch |
| **Output colorato** | ✅ ANSI codes | ✅ ANSI codes | ✅ ANSI codes |
| **JSON formatting** | ✅ PRETTY_PRINT | ✅ indent=2 | ✅ spaces=2 |

---

## 🎯 Funzionalità degli Script

### STEP 1: Ottenere Access Token

OAuth2 Client Credentials Grant:

```http
POST /oauth/token HTTP/1.1
Content-Type: application/x-www-form-urlencoded

grant_type=client_credentials
&client_id=0199c4b4-1c58-71ee-bdcd-a722cd52f45c
&client_secret=bADz2nOndPukIKeKEHzfXLC3hx140yyPrjC0lRYd
&scope=
```

**Risposta:**
```json
{
  "token_type": "Bearer",
  "expires_in": 31536000,
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGc..."
}
```

### STEP 2: Creare Contatti

POST con Bearer token:

```http
POST /api/surveys/contacts HTTP/1.1
Authorization: Bearer eyJ0eXAiOiJKV1QiLCJhbGc...
Content-Type: application/json

{
  "survey_id": 1,
  "contacts": [
    {
      "name": "Mario Rossi",
      "email": "mario.rossi@example.com",
      "phone": "+39 123 456 7890",
      "data": {"age": 35, "city": "Milano"}
    }
  ]
}
```

**Risposte Gestite:**
- **201**: Contatti creati ✅
- **403**: Permesso negato ⛔
- **404**: Survey non trovato ❌
- **422**: Errore validazione ⚠️
- **default**: Errore generico ❌

---

## 🔧 Personalizzazione

### Cambiare Survey ID

```php
const SURVEY_ID = 2;  // PHP
```

```python
'SURVEY_ID': 2,  # Python
```

```javascript
SURVEY_ID: 2,  // Node.js
```

### Modificare Contatti

```php
// PHP
const CONTACTS = [
    [
        'name' => 'Nuovo Contatto',
        'email' => 'nuovo@example.com',
        'data' => ['city' => 'Napoli'],
    ],
];
```

### Cambiare Base URL

```php
const BASE_URL = 'https://api.production.com';  // PHP
```

---

## 🐛 Troubleshooting

### Errore: "invalid_client" (401)

**Causa**: CLIENT_ID o CLIENT_SECRET errati.

**Fix**: Ottieni credenziali corrette dal seeder:
```bash
php artisan migrate && php artisan db:seed
cat extras/.oauth-credentials  # Per riferimento
```

### Errore: "Connection refused"

**Causa**: Server Laravel non in esecuzione.

**Fix**:
```bash
php artisan serve
```

### Errore: "Survey non trovato" (404)

**Causa**: Survey ID non esiste.

**Fix**: Verifica ID disponibili:
```bash
php artisan tinker
>>> Survey::pluck('name', 'id')
```

### Errore: "Permesso negato" (403)

**Causa**: Client OAuth non ha accesso al survey.

**Fix**: Verifica ownership nella [survey-contacts-api.md](./survey-contacts-api.md#ownership).

### Python: "ModuleNotFoundError: No module named 'requests'"

**Fix**:
```bash
pip3 install requests
```

### Node.js: "fetch is not defined"

**Fix**: Aggiorna a Node.js 18+
```bash
node --version  # Deve essere >= 18.0.0
```

---

## 📚 Documentazione Correlata

### API
- **[survey-contacts-api.md](./survey-contacts-api.md)** - Documentazione API completa
- **[api-testing.md](./api-testing.md)** - Test API dettagliato

### Setup
- **[INSTALLATION.md](./INSTALLATION.md)** - Setup completo progetto
- **[quick-start.md](./quick-start.md)** - Quick start guide

### Troubleshooting
- **[common-errors.md](./common-errors.md)** - Errori comuni e soluzioni
- **[oauth-client-owner-requirement.md](./oauth-client-owner-requirement.md)** - Requisiti OAuth

---

## ✅ Best Practices

### 1. Non Committare Credenziali Reali

```gitignore
# .gitignore
extras/.oauth-credentials
*.env
```

### 2. Usa Environment Variables in Produzione

**NON** usare credenziali hardcoded in produzione. Esempio:

```bash
export OAUTH_CLIENT_ID="xxx"
export OAUTH_CLIENT_SECRET="yyy"
export API_BASE_URL="https://api.production.com"
```

### 3. Rigenera Credenziali per Produzione

```bash
php artisan tinker
>>> $user = User::find(1);
>>> $client = $user->clients()->create([...]);
```

### 4. Monitora i Log

```bash
tail -f storage/logs/laravel.log
```

---

## 💡 Tips

- **Velocità**: PHP è il più veloce (nessuna dipendenza)
- **Debugging**: Python ha output più leggibile
- **Produzione**: Node.js ideale per frontend
- **CI/CD**: PHP già disponibile in container Laravel
- **Template**: Usa questi script come template per altri linguaggi

---

## 🎯 Vantaggi Approccio File Unico

| Aspetto | Beneficio |
|---------|-----------|
| **Distribuzione** | Copia singolo file e funziona |
| **Manutenzione** | Codice coeso e facile da leggere |
| **Onboarding** | Sviluppatori capiscono immediatamente |
| **Testing** | Facile cross-check implementazioni |
| **Portabilità** | Replicabile in qualsiasi linguaggio |
| **KISS** | Minima complessità, massima efficacia |

---

**Tutti gli script sono pronti all'uso!** 🎉

Per problemi o domande:
- [common-errors.md](./common-errors.md)
- [survey-contacts-api.md](./survey-contacts-api.md)
- [INSTALLATION.md](./INSTALLATION.md)

---

*Ultima modifica: 2025-10-08 - Refactoring DRY/KISS/SOLID con credenziali hardcoded*
