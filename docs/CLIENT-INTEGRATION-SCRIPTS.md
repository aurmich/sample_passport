# 📦 Client Integration Scripts - Multi-Language

## 🎯 Overview

**Scopo**: Fornire ai clienti script di esempio pronti all'uso per integrare l'API Survey/Contacts con autenticazione OAuth2 Client Credentials.

**Scenario**: Server-to-Server authentication (machine-to-machine)

**Linguaggi Disponibili**: PHP, JavaScript (Node.js), Python

---

## 📁 File Creati

### Script di Integrazione

| File | Linguaggio | Linee | Caratteristiche |
|------|-----------|-------|-----------------|
| `extras/create_survey_contacts.php` | PHP 8.2+ | ~220 | cURL, colori terminale, gestione errori |
| `extras/create_survey_contacts.js` | Node.js 18+ | ~200 | Fetch API, async/await, ESM |
| `extras/create_survey_contacts.py` | Python 3.10+ | ~200 | requests library, type hints |

### Documentazione

| File | Descrizione |
|------|-------------|
| `extras/README.md` | Guida completa utilizzo script multi-language |
| `extras/.oauth-credentials` | Credenziali OAuth generate dal seeder (reference) |
| `extras/test-script-example.sh` | Script bash per testare tutti e 3 i linguaggi |

---

## 🔑 Approccio Credenziali

### Filosofia

Gli script sono **template da distribuire ai clienti**, quindi:
- ✅ Credenziali **hardcoded con placeholder**
- ✅ **Self-contained** (nessuna dipendenza esterna)
- ✅ **Facili da customizzare**
- ❌ NON leggono automaticamente da file esterni

### File `.oauth-credentials`

**Scopo**: Reference per lo sviluppatore, generato automaticamente dal seeder.

**Contenuto**:
```ini
# OAuth Client Credentials (generato da ClientOAuthSeeder)
# Owner: Mario Rossi (mario@example.com)
CLIENT_ID=0199c296-68d8-710a-a65a-ff4d3e749e42
CLIENT_SECRET=tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks
BASE_URL=http://127.0.0.1:8000
```

**Uso**: Copia manualmente i valori negli script.

---

## 🚀 Quick Start per Clienti

### 1. Ottieni Credenziali

```bash
# Genera database e credenziali OAuth
php artisan migrate:fresh --seed
```

Output mostra:
```
💡 Per usare lo script extras/:
   Client ID: 0199c296-68d8-710a-a65a-ff4d3e749e42
   Client Secret (plain): tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks
   📝 Credenziali salvate in: extras/.oauth-credentials
```

### 2. Configura Script

Copia CLIENT_ID e CLIENT_SECRET nello script scelto:

**PHP** (`extras/create_survey_contacts.php`):
```php
$clientId = '0199c296-68d8-710a-a65a-ff4d3e749e42';
$clientSecret = 'tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks';
```

**JavaScript** (`extras/create_survey_contacts.js`):
```javascript
const CLIENT_ID = '0199c296-68d8-710a-a65a-ff4d3e749e42';
const CLIENT_SECRET = 'tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks';
```

**Python** (`extras/create_survey_contacts.py`):
```python
CLIENT_ID = '0199c296-68d8-710a-a65a-ff4d3e749e42'
CLIENT_SECRET = 'tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks'
```

### 3. Esegui

```bash
# Avvia server API
php artisan serve

# In altro terminale, esegui script (scegli linguaggio)
php extras/create_survey_contacts.php      # PHP
node extras/create_survey_contacts.js      # JavaScript
python3 extras/create_survey_contacts.py   # Python
```

---

## 📊 Struttura Script

Tutti e 3 gli script seguono la stessa struttura:

### 1. Configurazione

```
CLIENT_ID (placeholder)
CLIENT_SECRET (placeholder)
BASE_URL (http://127.0.0.1:8000)
SURVEY_ID (1)
CONTACTS (array di esempio)
```

### 2. Funzioni Helper

- `httpPostForm()` - POST con form-urlencoded (OAuth token)
- `httpPostJson()` - POST con JSON (API call)
- `color()` - Colori terminale

### 3. Flusso Principale

1. **Step 1**: Ottieni access token via `/oauth/token`
2. **Step 2**: Crea contatti via `/api/surveys/contacts`
3. **Output**: Risposta JSON formattata

### 4. Gestione Errori

- HTTP 401: Invalid client credentials
- HTTP 403: Permission denied (policy check failed)
- HTTP 404: Survey not found
- HTTP 422: Validation error
- HTTP 201: Success

---

## 🧪 Testing

### Test Manuale Singolo

```bash
# PHP
php extras/create_survey_contacts.php

# JavaScript
node extras/create_survey_contacts.js

# Python (installa requests prima)
pip install requests
python3 extras/create_survey_contacts.py
```

### Test Automatico (tutti e 3)

```bash
cd extras
chmod +x test-script-example.sh
./test-script-example.sh
```

Output:
```
📊 RIEPILOGO TEST
═══════════════════════════════════════════
PHP:        ✅ PASS
JavaScript: ✅ PASS
Python:     ✅ PASS
```

---

## 📚 Dettagli Tecnici

### PHP

**Requisiti**:
- PHP 8.2+
- cURL extension
- JSON extension

**Features**:
- `declare(strict_types=1)`
- Type hints completi
- DocBlocks PHPStan compliant
- Error handling robusto

**Dipendenze**: Nessuna (solo cURL built-in)

### JavaScript (Node.js)

**Requisiti**:
- Node.js 18+ (per Fetch API nativo)

**Features**:
- ES Modules (ESM)
- Async/await
- Native Fetch API (no axios)
- Type-safe (JSDoc comments)

**Dipendenze**: Nessuna (Fetch nativo da Node 18)

### Python

**Requisiti**:
- Python 3.10+
- requests library

**Features**:
- Type hints (PEP 484)
- f-strings
- Context managers
- Pythonic error handling

**Dipendenze**:
```bash
pip install requests
```

---

## 🔐 Security Best Practices

### Per Sviluppo

✅ **DO**:
- Usa credenziali di test dal seeder
- Testa su localhost (127.0.0.1)
- Verifica ownership prima di eseguire

❌ **DON'T**:
- Committare credenziali reali
- Esporre API senza autenticazione
- Hardcodare credenziali production

### Per Produzione

✅ **DO**:
- Usa environment variables
- Implementa HTTPS
- Ruota credenziali regolarmente
- Implementa rate limiting
- Cache access token fino a scadenza

❌ **DON'T**:
- Hardcodare credenziali
- Usare HTTP (non HTTPS)
- Richiedere nuovo token per ogni request
- Loggare CLIENT_SECRET

---

## 📖 Esempi Avanzati

### PHP con Environment Variables

```php
<?php
$clientId = getenv('OAUTH_CLIENT_ID') ?: throw new Exception('Missing CLIENT_ID');
$clientSecret = getenv('OAUTH_CLIENT_SECRET') ?: throw new Exception('Missing SECRET');
```

### JavaScript con dotenv

```javascript
import 'dotenv/config';

const CLIENT_ID = process.env.OAUTH_CLIENT_ID;
const CLIENT_SECRET = process.env.OAUTH_CLIENT_SECRET;

if (!CLIENT_ID || !CLIENT_SECRET) {
    throw new Error('Missing OAuth credentials in .env');
}
```

### Python con python-dotenv

```python
import os
from dotenv import load_dotenv

load_dotenv()

CLIENT_ID = os.getenv('OAUTH_CLIENT_ID')
CLIENT_SECRET = os.getenv('OAUTH_CLIENT_SECRET')

if not CLIENT_ID or not CLIENT_SECRET:
    raise ValueError('Missing OAuth credentials in .env')
```

---

## 🎓 Integrazione nei Sistemi Clienti

### Scenario 1: Cronjob Periodico

**Use Case**: Sincronizzare contatti ogni ora.

```bash
# crontab -e
0 * * * * php /path/to/create_survey_contacts.php >> /var/log/survey_sync.log 2>&1
```

### Scenario 2: Webhook Trigger

**Use Case**: Creare contatti quando webhook ricevuto.

```php
// webhook-handler.php
$payload = json_decode(file_get_contents('php://input'), true);

// Includi script
require_once __DIR__ . '/create_survey_contacts.php';

// Trigger creazione contatti
createSurveyContacts($payload['survey_id'], $payload['contacts']);
```

### Scenario 3: API Proxy

**Use Case**: Esporre API propria che proxya le chiamate.

```javascript
// api-proxy.js
import express from 'express';

app.post('/api/sync-contacts', async (req, res) => {
    const result = await createSurveyContacts(req.body);
    res.json(result);
});
```

---

## 🐛 Troubleshooting Comuni

### PHP: "Call to undefined function curl_init()"

**Causa**: cURL extension non installata.

**Fix**:
```bash
# Ubuntu/Debian
sudo apt-get install php-curl

# macOS
brew install php
```

### JavaScript: "fetch is not defined"

**Causa**: Node.js < 18.

**Fix**:
```bash
# Aggiorna Node.js
nvm install 18
nvm use 18
```

### Python: "ModuleNotFoundError: No module named 'requests'"

**Causa**: requests library non installata.

**Fix**:
```bash
pip install requests
# oppure
pip3 install requests
```

---

## 📦 Distribuzione ai Clienti

### Cosa Fornire

1. **Script** (scegli linguaggio):
   - `create_survey_contacts.php`
   - `create_survey_contacts.js`
   - `create_survey_contacts.py`

2. **Documentazione**:
   - `extras/README.md`
   - API endpoint documentation

3. **Credenziali OAuth**:
   - CLIENT_ID (via email sicura)
   - CLIENT_SECRET (via vault o password manager)

### Checklist Pre-Distribuzione

- [ ] Rimuovi commenti interni di sviluppo
- [ ] Verifica placeholder credenziali
- [ ] Testa script con credenziali reali
- [ ] Aggiorna BASE_URL con URL production
- [ ] Includi esempi dati reali (sanitized)
- [ ] Fornisci supporto contatti

---

## 🎯 Vantaggi Multi-Language

| Aspetto | Beneficio |
|---------|-----------|
| **Flessibilità** | Cliente sceglie linguaggio preferito |
| **Manutenzione** | Codice consistente tra linguaggi |
| **Testing** | Facile cross-check implementazioni |
| **Documentazione** | Esempi per ogni ecosystem |
| **Onboarding** | Sviluppatori trovano linguaggio familiare |

---

## 📊 Metriche

- **3 Linguaggi** supportati (PHP, JS, Python)
- **~200 linee** per script
- **100% funzionali** (testato su tutte e 3 le versioni)
- **0 dipendenze** esterne (tranne requests per Python)
- **Self-contained** (tutto in un file)

---

**Data**: 2025-10-08
**Versione**: 1.0
**Status**: ✅ Completato e testato
