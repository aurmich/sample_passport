# 📦 Client Integration Scripts - Multi-Language

## 🎯 Overview

**Scopo**: Fornire ai clienti script di esempio pronti all'uso per integrare l'API Survey/Contacts con autenticazione OAuth2 Client Credentials.

**Scenario**: Server-to-Server authentication (machine-to-machine)

**Linguaggi Disponibili**: PHP, JavaScript (Node.js), Python

**✨ Novità**: **Auto-load credenziali** - gli script caricano automaticamente CLIENT_ID e CLIENT_SECRET da `extras/.oauth-credentials`!

---

## 📁 File Disponibili

### Script di Integrazione

| File | Linguaggio | Linee | Auto-Load | Caratteristiche |
|------|-----------|-------|-----------|-----------------|
| `extras/create_survey_contacts.php` | PHP 8.2+ | ~220 | ✅ | cURL, colori terminale, parse_ini_file |
| `extras/create_survey_contacts.js` | Node.js 18+ | ~200 | ✅ | Fetch API, async/await, ES Modules |
| `extras/create_survey_contacts.py` | Python 3.10+ | ~200 | ✅ | requests, type hints, Path |

### File di Supporto

| File | Descrizione |
|------|-------------|
| `extras/README.md` | Guida completa utilizzo script multi-language |
| `extras/.oauth-credentials` | Credenziali OAuth generate dal seeder (auto-loaded) |
| `extras/package.json` | Configurazione Node.js (ES Modules) |
| `setup-dev.sh` | Setup automatico completo (root project) |

---

## 🚀 Quick Start (2 Comandi!)

### Setup Automatico con script-dev.sh

```bash
# 1. Setup completo (database + seeders + credenziali OAuth)
./setup-dev.sh

# 2. Avvia server
php artisan serve

# 3. In altro terminale, esegui script (scegli linguaggio)
php extras/create_survey_contacts.php      # PHP
node extras/create_survey_contacts.js      # JavaScript
python3 extras/create_survey_contacts.py   # Python
```

**NO configurazione manuale!** Le credenziali vengono caricate automaticamente da `extras/.oauth-credentials`.

---

## 🔑 Approccio Credenziali (Nuovo!)

### Caricamento Automatico

**Filosofia**: Gli script caricano automaticamente le credenziali dal file `.oauth-credentials`, eliminando la necessità di configurazione manuale.

**Vantaggi**:
- ✅ **Zero configurazione** manuale
- ✅ **Pronto all'uso** dopo setup
- ✅ **Meno errori** (no copy-paste sbagliato)
- ✅ **Workflow rapido** per sviluppo

### File `.oauth-credentials`

**Scopo**: Generato automaticamente dal seeder, contiene credenziali OAuth per Mario Rossi.

**Contenuto**:
```ini
# OAuth Client Credentials (generato da ClientOAuthSeeder)
# Owner: Mario Rossi (mario@example.com)
CLIENT_ID=0199c4b4-1c58-71ee-bdcd-a722cd52f45c
CLIENT_SECRET=bADz2nOndPukIKeKEHzfXLC3hx140yyPrjC0lRYd
BASE_URL=http://127.0.0.1:8000
```

**Uso**: Gli script lo leggono automaticamente all'avvio.

### Come Funziona (Per Linguaggio)

#### PHP
```php
$credentialsFile = __DIR__.'/.oauth-credentials';
$credentials = parse_ini_file($credentialsFile);

$clientId = $credentials['CLIENT_ID'];
$clientSecret = $credentials['CLIENT_SECRET'];
$baseUrl = $credentials['BASE_URL'] ?? 'http://127.0.0.1:8000';
```

#### JavaScript (Node.js)
```javascript
import { readFileSync } from 'fs';
import { join, dirname } from 'path';

const __dirname = dirname(fileURLToPath(import.meta.url));
const credentialsPath = join(__dirname, '.oauth-credentials');
const credentials = readFileSync(credentialsPath, 'utf8');

// Parse credenziali...
```

#### Python
```python
from pathlib import Path

script_dir = Path(__file__).parent
credentials_path = script_dir / '.oauth-credentials'

with open(credentials_path, 'r') as f:
    lines = f.readlines()

# Parse credenziali...
```

---

## 📊 Struttura Script

Tutti e 3 gli script seguono la stessa struttura:

### 1. Caricamento Credenziali (NUOVO!)

```
Lettura file .oauth-credentials
↓
Parse formato INI
↓
Estrazione CLIENT_ID, CLIENT_SECRET, BASE_URL
↓
Verifica presenza valori
↓
Output conferma caricamento
```

### 2. Configurazione Dati

```
SURVEY_ID (1 - default)
CONTACTS (array di esempio con 3 contatti)
```

### 3. Funzioni Helper

- `httpPostForm()` - POST con form-urlencoded (OAuth token)
- `httpPostJson()` - POST con JSON (API call)
- `color()` - Colori terminale

### 4. Flusso Principale

1. **Step 1**: Ottieni access token via `/oauth/token`
2. **Step 2**: Crea contatti via `/api/surveys/contacts`
3. **Output**: Risposta JSON formattata con colori

### 5. Gestione Errori

- **Missing credentials file**: Exit con messaggio "Esegui prima: ./setup-dev.sh"
- **HTTP 401**: Invalid client credentials
- **HTTP 403**: Permission denied (policy check failed)
- **HTTP 404**: Survey not found
- **HTTP 422**: Validation error
- **HTTP 201**: Success

---

## 🧪 Testing

### Test Singolo

```bash
# PHP
php extras/create_survey_contacts.php

# JavaScript
node extras/create_survey_contacts.js

# Python (installa requests se necessario)
pip install requests
python3 extras/create_survey_contacts.py
```

### Output Atteso

```
🔑 Credenziali caricate da: extras/.oauth-credentials
   Client ID: 0199c4b4-1c58-71ee-bdcd-a722cd52f45c
   Base URL: http://127.0.0.1:8000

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
  "contacts_created": 3
}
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
- `parse_ini_file()` per credenziali
- DocBlocks PHPStan compliant
- Error handling robusto

**Dipendenze**: Nessuna (solo cURL built-in)

### JavaScript (Node.js)

**Requisiti**:
- Node.js 18+ (per Fetch API nativo)

**Features**:
- ES Modules (ESM) - `package.json` con `"type": "module"`
- Async/await
- Native Fetch API (no axios)
- File system per lettura credenziali
- Type-safe (JSDoc comments)

**Dipendenze**: Nessuna (Fetch nativo da Node 18)

**Note**: Richiede `package.json` in extras/ con `"type": "module"` per ES Modules.

### Python

**Requisiti**:
- Python 3.10+
- requests library

**Features**:
- Type hints (PEP 484)
- f-strings
- `pathlib.Path` per file system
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
- Usa `./setup-dev.sh` per generare credenziali
- Testa su localhost (127.0.0.1)
- Verifica ownership prima di eseguire
- `.oauth-credentials` in `.gitignore` (già configurato)

❌ **DON'T**:
- Committare credenziali reali in git
- Esporre API senza autenticazione
- Hardcodare credenziali production

### Per Produzione

✅ **DO**:
- Usa environment variables invece di file
- Implementa HTTPS obbligatorio
- Ruota credenziali regolarmente
- Implementa rate limiting
- Cache access token fino a scadenza

❌ **DON'T**:
- Usare file credenziali in production
- Usare HTTP (non HTTPS)
- Richiedere nuovo token per ogni request
- Loggare CLIENT_SECRET

---

## 📖 Esempi Avanzati

### PHP con Environment Variables (Production)

```php
<?php
$clientId = getenv('OAUTH_CLIENT_ID') ?: throw new Exception('Missing CLIENT_ID');
$clientSecret = getenv('OAUTH_CLIENT_SECRET') ?: throw new Exception('Missing SECRET');
$baseUrl = getenv('API_BASE_URL') ?: 'https://api.production.com';
```

### JavaScript con dotenv (Production)

```javascript
import 'dotenv/config';

const CLIENT_ID = process.env.OAUTH_CLIENT_ID;
const CLIENT_SECRET = process.env.OAUTH_CLIENT_SECRET;
const BASE_URL = process.env.API_BASE_URL || 'https://api.production.com';

if (!CLIENT_ID || !CLIENT_SECRET) {
    throw new Error('Missing OAuth credentials in .env');
}
```

### Python con python-dotenv (Production)

```python
import os
from dotenv import load_dotenv

load_dotenv()

CLIENT_ID = os.getenv('OAUTH_CLIENT_ID')
CLIENT_SECRET = os.getenv('OAUTH_CLIENT_SECRET')
BASE_URL = os.getenv('API_BASE_URL', 'https://api.production.com')

if not CLIENT_ID or not CLIENT_SECRET:
    raise ValueError('Missing OAuth credentials in .env')
```

---

## 🎓 Integrazione nei Sistemi Clienti

### Scenario 1: Cronjob Periodico

**Use Case**: Sincronizzare contatti ogni ora.

```bash
# crontab -e
0 * * * * /usr/bin/php /path/to/create_survey_contacts.php >> /var/log/survey_sync.log 2>&1
```

### Scenario 2: Webhook Trigger

**Use Case**: Creare contatti quando webhook ricevuto.

```php
// webhook-handler.php
$payload = json_decode(file_get_contents('php://input'), true);

// Includi e usa le funzioni
require_once __DIR__ . '/create_survey_contacts.php';
```

### Scenario 3: CI/CD Pipeline

**Use Case**: Testare API durante deployment.

```yaml
# .github/workflows/test-api.yml
- name: Test API Integration
  run: |
    echo "CLIENT_ID=${{ secrets.OAUTH_CLIENT_ID }}" > extras/.oauth-credentials
    echo "CLIENT_SECRET=${{ secrets.OAUTH_CLIENT_SECRET }}" >> extras/.oauth-credentials
    echo "BASE_URL=${{ secrets.API_URL }}" >> extras/.oauth-credentials
    node extras/create_survey_contacts.js
```

---

## 🐛 Troubleshooting Comuni

### "File .oauth-credentials non trovato"

**Causa**: Setup non eseguito o credenziali non generate.

**Fix**:
```bash
./setup-dev.sh
```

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

# Verifica versione
node --version  # Deve essere >= 18.0.0
```

### JavaScript: "Cannot use import statement outside a module"

**Causa**: Manca `package.json` con `"type": "module"`.

**Fix**:
```bash
# Verifica che extras/package.json esista
cat extras/package.json | grep '"type"'

# Se manca, crealo manualmente o rigenera
./setup-dev.sh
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

### Cosa Fornire (2 Opzioni)

#### Opzione A: Development Mode (Auto-Load)

1. **Script** (scegli linguaggio):
   - `create_survey_contacts.php`
   - `create_survey_contacts.js` + `package.json`
   - `create_survey_contacts.py`

2. **File `.oauth-credentials`** con credenziali cliente

3. **Documentazione**:
   - `extras/README.md`
   - Istruzioni esecuzione

#### Opzione B: Production Mode (Env Variables)

1. **Script modificato** per usare env variables

2. **Documentazione variabili**:
   ```bash
   export OAUTH_CLIENT_ID="xxx"
   export OAUTH_CLIENT_SECRET="yyy"
   export API_BASE_URL="https://api.production.com"
   ```

3. **Guida deployment**

### Checklist Pre-Distribuzione

- [ ] Rimuovi commenti interni di sviluppo
- [ ] Testa script con credenziali cliente
- [ ] Aggiorna BASE_URL con URL production
- [ ] Includi esempi dati reali (sanitized)
- [ ] Documenta formato dati attesi
- [ ] Fornisci supporto contatti
- [ ] Verifica HTTPS endpoint

---

## 🎯 Vantaggi Multi-Language + Auto-Load

| Aspetto | Beneficio |
|---------|-----------|
| **Zero Config** | Script funziona immediatamente dopo setup |
| **Flessibilità** | Cliente sceglie linguaggio preferito |
| **Developer UX** | No copy-paste credenziali manuale |
| **Manutenzione** | Codice consistente tra linguaggi |
| **Testing** | Facile cross-check implementazioni |
| **Onboarding** | Sviluppatori trovano linguaggio familiare |

---

## 📊 Metriche

- **3 Linguaggi** supportati (PHP, JS, Python)
- **~220 linee** per script (include auto-load)
- **100% funzionali** (testato su tutte e 3 le versioni)
- **0 configurazione** manuale richiesta
- **Auto-load credenziali** implementato in tutti
- **1 comando setup** (`./setup-dev.sh`)

---

## 🆕 Changelog

### v2.0 (2025-10-08)

**Breaking Changes**:
- ✨ Implementato auto-load credenziali da `.oauth-credentials`
- ✨ Aggiunto script `setup-dev.sh` per setup automatico
- ✨ Aggiunto `package.json` per ES Modules support
- ✨ Aggiunto README.md completo in extras/

**Improvements**:
- ✅ Eliminata necessità di configurazione manuale
- ✅ Workflow sviluppo semplificato (2 comandi)
- ✅ Gestione errori migliorata (file mancante)
- ✅ Output più user-friendly

**Migration Guide (v1 → v2)**:

Se hai script v1 con credenziali hardcoded:

1. Esegui `./setup-dev.sh` per generare `.oauth-credentials`
2. Gli script v2 caricheranno automaticamente le credenziali
3. Le vecchie variabili hardcoded vengono ignorate

---

**Data**: 2025-10-08
**Versione**: 2.0
**Status**: ✅ Completato e testato (PHP, JS, Python)
**Breaking**: Sì (richiede setup-dev.sh)
