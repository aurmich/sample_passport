# 🤖 Setup Automation - Miglioramenti 2025-10-08

## 📝 Sommario

Sistema di setup automatico completo per rendere il progetto PassportTest facilmente riutilizzabile in nuove installazioni.

---

## ✨ Modifiche Implementate

### 1. Script PHP Auto-configurante

**File**: `extras/create_survey_contacts.php`

**Modifiche**:
- ✅ Rimossa configurazione hardcoded
- ✅ Lettura automatica credenziali da `extras/.oauth-credentials`
- ✅ Supporto commenti nel file credenziali
- ✅ Validazione credenziali con messaggi chiari
- ✅ Gestione BASE_URL configurabile

**Prima:**
```php
$clientId = '0199c09d-6e73-734e-bc0f-1abe3fa0c93c';  // Hardcoded
$clientSecret = 'kucWz0ESlSszTaCkltqMtF2y6dtJgfuQSHrffHNr';  // Hardcoded
```

**Dopo:**
```php
// Legge da extras/.oauth-credentials (generato automaticamente)
$credentials = parseCredentialsFile(__DIR__.'/.oauth-credentials');
$clientId = $credentials['CLIENT_ID'];
$clientSecret = $credentials['CLIENT_SECRET'];
$baseUrl = $credentials['BASE_URL'] ?? 'http://127.0.0.1:8000';
```

### 2. Seeder OAuth Migliorato

**File**: `database/seeders/ClientOAuthSeeder.php`

**Modifiche**:
- ✅ Salva credenziali in formato strutturato
- ✅ Include commenti informativi
- ✅ Aggiunge BASE_URL configurabile
- ✅ Output chiaro con istruzioni

**File generato** (`extras/.oauth-credentials`):
```ini
# OAuth Client Credentials (generato da ClientOAuthSeeder)
# Owner: Mario Rossi (mario@example.com)
CLIENT_ID=0199c296-68d8-710a-a65a-ff4d3e749e42
CLIENT_SECRET=tT5KZn6xYm5sM87JWfQBNxEgruZjUZ5IE8qmW0Ks
BASE_URL=http://127.0.0.1:8000
```

### 3. Nuova Documentazione

**File creato**: `docs/INSTALLATION.md`

**Contenuto**:
- 🚀 Setup completo in 5 minuti
- 📦 Elenco dettagliato di tutti i dati generati dai seeder
- 🧪 Guida test dello script automatico
- 🔧 Comandi utili per verifica e debug
- 🐛 Troubleshooting specifico per setup automatico
- ✅ Checklist post-installazione

### 4. README Aggiornato

**File**: `docs/README.md`

**Sezioni aggiornate**:
- ✅ Quick Start con setup automatico (raccomandato)
- ✅ Setup manuale come alternativa avanzata
- ✅ Script PHP con istruzioni aggiornate
- ✅ Riferimenti alla nuova documentazione

---

## 🎯 Flusso Setup Automatico

```bash
# 1. Clone/Navigate
cd /var/www/_bases/passporttest

# 2. Install
composer install

# 3. Configure
cp .env.example .env
php artisan key:generate

# 4. Database
touch database/database.sqlite
touch database/testing.sqlite

# 5. Auto-setup
php artisan migrate && php artisan db:seed
php artisan passport:keys

# 6. Test
php artisan serve
php extras/create_survey_contacts.php  # Legge credenziali automaticamente
```

**Tempo totale**: ~5 minuti

---

## 📊 Dati Generati Automaticamente

### Entities
- **4 Users**: Mario, Luigi, Anna, Paolo
- **3 Customers**: ACME Inc, Tech Corp, Startup XYZ
- **2 OAuth Clients**: Mario API Client, Luigi API Client
- **4 Surveys**: Customer Satisfaction, Employee Feedback, Product Launch, Market Research

### Relazioni
- **6 User-Customer** collegamenti
- **5 Customer-Survey** collegamenti

### File Generati
- `extras/.oauth-credentials` - Credenziali OAuth Client di Mario

---

## ✅ Test di Verifica

### Test Eseguito

```bash
php artisan migrate && php artisan db:seed
# ✅ 4 Users creati
# ✅ 3 Customers creati
# ✅ 2 Client OAuth creati
# ✅ 4 Surveys creati
# ✅ 6 User-Customer collegamenti
# ✅ 5 Customer-Survey collegamenti

php artisan passport:keys
# ✅ Encryption keys generated successfully

php artisan serve &
php extras/create_survey_contacts.php
# ✅ Credenziali caricate da: extras/.oauth-credentials
# ✅ Token ottenuto con successo
# ✅ Contatti creati con successo (3 contatti)
```

**Risultato**: ✅ 100% funzionante

---

## 📚 Documentazione Aggiornata

### File Nuovi
- `docs/INSTALLATION.md` - Setup automatico completo

### File Aggiornati
- `docs/README.md` - Riferimenti setup automatico
- `extras/create_survey_contacts.php` - Auto-configurazione
- `database/seeders/ClientOAuthSeeder.php` - Salvataggio credenziali

---

## 🎓 Vantaggi

| Aspetto | Prima | Dopo |
|---------|-------|------|
| **Setup Time** | 30+ minuti | 5 minuti |
| **Configurazione Manuale** | Richiesta | Automatica |
| **Credenziali OAuth** | Copia/incolla manuale | Generato + salvato |
| **Consistenza Dati** | Varia | Sempre uguale |
| **Riproducibilità** | Difficile | Immediata |
| **Onboarding Nuovi Dev** | Complesso | Semplice |

---

## 🔍 Dettagli Tecnici

### Parsing Credenziali

Lo script PHP ora supporta file `.oauth-credentials` con:
- Commenti (`#` a inizio linea)
- Righe vuote
- Formato `KEY=VALUE`

```php
foreach (file($credentialsFile) as $line) {
    $line = trim($line);
    if (empty($line) || str_starts_with($line, '#')) continue;
    if (str_contains($line, '=')) {
        [$key, $value] = explode('=', $line, 2);
        $credentials[trim($key)] = trim($value);
    }
}
```

### Formato Credenziali

```ini
# Commenti supportati
KEY1=value1
KEY2=value2
# Altro commento
KEY3=value3
```

---

## 🚀 Next Steps

Per ulteriori miglioramenti:

1. **CI/CD**: Integrare setup automatico in pipeline
2. **Docker**: Dockerfile con setup preconfigurato
3. **Demo Env**: Env variabili per demo online
4. **Seeder Customizzabili**: Flag per dati personalizzati

---

## 📝 Note di Migrazione

### Per Sviluppatori Esistenti

Se hai già un setup locale:

```bash
# Backup database attuale (opzionale)
cp database/database.sqlite database/database.backup.sqlite

# Aggiorna con nuovo setup
git pull
php artisan migrate && php artisan db:seed

# Le tue credenziali OAuth sono ora in:
cat extras/.oauth-credentials
```

### Per Nuove Installazioni

Segui semplicemente: [`docs/INSTALLATION.md`](./INSTALLATION.md)

---

**Data**: 2025-10-08
**Versione**: 1.0
**Status**: ✅ Completato e testato
