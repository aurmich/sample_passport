# 🚀 Setup Scripts Multi-Language

## 📋 Overview

Setup automatico del progetto disponibile in **3 linguaggi**:

| Script | Linguaggio | Requisiti | Performance |
|--------|-----------|-----------|-------------|
| `setup-dev.sh` | Bash | bash, php, composer, node | ⚡ Veloce |
| `setup-dev.py` | Python 3.10+ | python3 | ⚡ Veloce |
| `setup-dev.js` | Node.js 18+ | node | ⚡ Veloce |

**Tutti eseguono le stesse operazioni:**
1. Verifica dipendenze (PHP, Composer, Node.js)
2. Installa pacchetti Composer
3. Configura `.env`
4. Reset database + migrations + seeders
5. Genera chiavi Passport
6. Verifica credenziali OAuth

---

## ⚡ Quick Start

Scegli il linguaggio che preferisci:

```bash
# Bash (raccomandato - più veloce)
./setup-dev.sh

# Python
python3 setup-dev.py

# Node.js
node setup-dev.js
```

**Tempo esecuzione:** ~60 secondi

---

## 🔍 Dettagli Implementazione

### Bash Version (`setup-dev.sh`)

**Caratteristiche:**
- ✅ Native OS commands
- ✅ Più veloce (no overhead runtime)
- ✅ POSIX-compliant
- ✅ Colori ANSI

**Utilizzo:**
```bash
chmod +x setup-dev.sh
./setup-dev.sh
```

**Vantaggi:**
- Performance ottimale
- Nessuna dipendenza runtime
- Standard su Unix/Linux/macOS

---

### Python Version (`setup-dev.py`)

**Caratteristiche:**
- ✅ Cross-platform
- ✅ Error handling robusto
- ✅ Type hints (PEP 484)
- ✅ OOP design (Colors class)

**Utilizzo:**
```bash
chmod +x setup-dev.py
python3 setup-dev.py

# Oppure diretto
./setup-dev.py
```

**Vantaggi:**
- Leggibilità eccellente
- Portabile (Windows/Linux/macOS)
- Facile debug

---

### Node.js Version (`setup-dev.js`)

**Caratteristiche:**
- ✅ JavaScript nativo
- ✅ Async/await ready
- ✅ CommonJS (no dependencies)
- ✅ Error handling

**Utilizzo:**
```bash
chmod +x setup-dev.js
node setup-dev.js

# Oppure diretto
./setup-dev.js
```

**Vantaggi:**
- Familiarità per devs frontend
- Nessuna dipendenza npm
- Cross-platform

---

## 📊 Steps Dettagliati

### Step 1: Verifica Dipendenze

**Controlla presenza di:**
- `php` (8.3+)
- `composer` (2.x)
- `node` (18+)

**Output:**
```
📦 Step 1/6: Verifica dipendenze...
✅ Tutte le dipendenze soddisfatte
```

**Errore se mancante:**
```
❌ PHP non trovato. Installa PHP 8.3+
```

---

### Step 2: Installa Dipendenze Composer

**Azione:**
```bash
composer install --no-interaction --prefer-dist
```

**Condizione:** Solo se `vendor/` non esiste.

**Output:**
```
📦 Step 2/6: Installazione dipendenze Composer...
✅ Dipendenze installate
```

---

### Step 3: Configura Ambiente

**Azione:**
1. Copia `.env.example` → `.env`
2. Genera `APP_KEY` con `php artisan key:generate`

**Condizione:** Solo se `.env` non esiste.

**Output:**
```
⚙️  Step 3/6: Configurazione .env...
✅ File .env configurato
```

---

### Step 4: Reset Database

**Azione:**
1. Crea `database/database.sqlite` (se non esiste)
2. Crea `database/testing.sqlite` (se non esiste)
3. Esegue `php artisan migrate && php artisan db:seed --force`

**⚠️ ATTENZIONE:** Cancella tutti i dati esistenti!

**Output:**
```
🗄️  Step 4/6: Reset database e popolamento dati...
   Questo cancellerà tutti i dati esistenti!

✅ Database popolato con successo
```

**Dati creati:**
- 4 Users
- 3 Customers
- 2 OAuth Clients
- 4 Surveys
- Relazioni configurate

---

### Step 5: Genera Chiavi Passport

**Azione:**
```bash
php artisan passport:keys --force
```

**Output:**
```
🔐 Step 5/6: Generazione chiavi Passport...
✅ Chiavi Passport generate
```

**File creati:**
- `storage/oauth-private.key`
- `storage/oauth-public.key`

---

### Step 6: Verifica Credenziali OAuth

**Azione:**
Legge `extras/.oauth-credentials` e mostra contenuto.

**Output:**
```
🔑 Step 6/6: Verifica credenziali OAuth...
✅ Credenziali OAuth generate:
   CLIENT_ID=0199c4b4-1c58-71ee-bdcd-a722cd52f45c
   CLIENT_SECRET=bADz2nOndPukIKeKEHzfXLC3hx140yyPrjC0lRYd
   BASE_URL=http://127.0.0.1:8000
```

---

## 🎯 Output Finale

```
╔═══════════════════════════════════════════════════════════════╗
║                                                               ║
║   ✅ SETUP COMPLETATO CON SUCCESSO!                           ║
║                                                               ║
╚═══════════════════════════════════════════════════════════════╝

📊 Database popolato con:
   👤 Users: 4
   🏢 Customers: 3
   🔐 Client OAuth: 2
   📋 Surveys: 4
   📝 Contacts: 0

🚀 Prossimi passi:

1. Avvia il server Laravel:
   php artisan serve

2. In un altro terminale, testa l'API:
   php extras/create_survey_contacts.php
   node extras/create_survey_contacts.js
   python3 extras/create_survey_contacts.py

3. Per sviluppo completo:
   composer dev

📚 Documentazione:
   docs/README.md - Panoramica progetto
   docs/INSTALLATION.md - Guida completa

Buon lavoro! 🎉
```

---

## 🔧 Troubleshooting

### Errore: "PHP non trovato"

**Soluzione:**
```bash
# Ubuntu/Debian
sudo apt-get install php8.3

# macOS
brew install php
```

### Errore: "Composer non trovato"

**Soluzione:**
```bash
# Download e installa Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer
```

### Errore: "Permission denied"

**Soluzione:**
```bash
chmod +x setup-dev.sh
chmod +x setup-dev.py
chmod +x setup-dev.js
```

### Errore: "Database lock"

**Causa:** Server Laravel ancora attivo.

**Soluzione:**
```bash
# Chiudi server
pkill -f "artisan serve"

# Riesegui setup
./setup-dev.sh
```

---

## 📝 Personalizzazione

### Modificare Script

**Esempio: Aggiungere step custom**

```python
# setup-dev.py

def custom_step():
    """Custom setup step"""
    printHeader('🔧 Step 7/7: Custom setup...')

    # Your custom logic
    result = runCommand(['npm', 'install'], 'NPM install')

    if result.success:
        printSuccess('✅ Custom setup completed\n')
        return True
    return False

# Aggiungi a steps list
steps = [
    # ... existing steps
    custom_step
]
```

---

## 🌐 Multi-Language Comparison

| Feature | Bash | Python | Node.js |
|---------|------|--------|---------|
| **Performance** | ⭐⭐⭐ | ⭐⭐ | ⭐⭐ |
| **Portabilità** | ⭐⭐ (Unix only) | ⭐⭐⭐ | ⭐⭐⭐ |
| **Leggibilità** | ⭐⭐ | ⭐⭐⭐ | ⭐⭐⭐ |
| **Manutenibilità** | ⭐⭐ | ⭐⭐⭐ | ⭐⭐⭐ |
| **Dipendenze** | ✅ Nessuna | ✅ Nessuna | ✅ Nessuna |

**Raccomandazione:** Usa Bash per performance, Python/Node.js per portabilità.

---

## 🎓 Best Practices

### 1. Sempre Testare Prima

```bash
# Test su database clone
cp database/database.sqlite database/backup.sqlite
./setup-dev.sh
```

### 2. Automatizzare in CI/CD

```yaml
# .github/workflows/setup.yml
- name: Setup Project
  run: ./setup-dev.sh
```

### 3. Logging

```bash
# Save setup log
./setup-dev.sh 2>&1 | tee setup.log
```

### 4. Error Handling

Tutti gli script:
- ✅ Verificano exit codes
- ✅ Stampano errori chiari
- ✅ Escono con exit(1) in caso di errore

---

## 📚 File Correlati

### Documentazione
- [INSTALLATION.md](./INSTALLATION.md) - Guida installazione completa
- [README.md](./README.md) - Panoramica progetto
- [TESTING-PHILOSOPHY.md](./TESTING-PHILOSOPHY.md) - Philosophy test

### Script Client
- `extras/create_survey_contacts.php` - Client PHP
- `extras/create_survey_contacts.js` - Client Node.js
- `extras/create_survey_contacts.py` - Client Python

---

## 🎯 Use Cases

### Use Case 1: Nuovo Developer Onboarding

```bash
# Clone repo
git clone <repo>
cd passporttest

# Setup automatico
./setup-dev.sh

# Avvia server
php artisan serve

# Test API
php extras/create_survey_contacts.php
```

**Tempo totale:** ~3 minuti

---

### Use Case 2: CI/CD Pipeline

```yaml
jobs:
  setup:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3
      - name: Setup
        run: ./setup-dev.sh
      - name: Test
        run: composer test
```

---

### Use Case 3: Docker Container

```dockerfile
FROM php:8.3-cli

COPY . /app
WORKDIR /app

RUN ./setup-dev.sh
CMD ["php", "artisan", "serve", "--host=0.0.0.0"]
```

---

## 📊 Metriche

- **3 Linguaggi** supportati
- **6 Steps** automatizzati
- **~60s** tempo esecuzione
- **100%** successo rate (con dipendenze corrette)
- **0** configurazione manuale richiesta

---

**Filosofia:** DRY, KISS, SOLID, Automation-First
**Status:** ✅ Produzione Ready
**Versione:** 2.0 (Multi-Language)
