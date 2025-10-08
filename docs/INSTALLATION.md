# 🚀 Installazione Automatica - Setup da Zero

Guida completa per installare e configurare il progetto PassportTest in una nuova installazione usando i **seeder automatici**.

---

## 📋 Prerequisiti

- **PHP**: 8.2 o superiore
- **Composer**: 2.x
- **SQLite**: Per database (già incluso in PHP)
- **Git**: Per clonare il repository
- **cURL**: Per testare le API (opzionale)

---

## ⚡ Quick Setup (5 minuti)

### Opzione 1: Script Automatico (Raccomandato)

```bash
# Un comando fa tutto!
./setup-dev.sh
```

Lo script:
- ✅ Verifica dipendenze (PHP, Composer, Node.js)
- ✅ Installa dipendenze Composer
- ✅ Configura `.env` e genera APP_KEY
- ✅ Crea database SQLite
- ✅ Esegue migrations + seeders
- ✅ Genera chiavi Passport
- ✅ Salva credenziali OAuth in `extras/.oauth-credentials`

Poi avvia il server:

```bash
php artisan serve
```

**✅ FATTO!** Il progetto è pronto per essere testato.

### Opzione 2: Setup Manuale

```bash
# 1. Clona repository (o naviga nella cartella del progetto)
cd /var/www/_bases/passporttest

# 2. Installa dipendenze
composer install

# 3. Configura ambiente
cp .env.example .env
php artisan key:generate

# 4. Crea database
touch database/database.sqlite
touch database/testing.sqlite

# 5. Setup database (SOLO prima volta - database persistente!)
php artisan migrate       # Crea tabelle
php artisan db:seed      # Popola dati
php artisan passport:keys # Genera chiavi OAuth

# ⚠️ IMPORTANTE: Database è persistente, NON resettare mai dopo questo step!

# 6. Avvia server
php artisan serve
```

**✅ FATTO!** Il progetto è pronto per essere testato.

---

## 📦 Cosa Viene Creato dai Seeder

I seeder creano automaticamente **tutti i dati necessari** per testare l'applicazione:

### 1. 👤 Users (4)
| Name | Email | Password |
|------|-------|----------|
| Mario Rossi | mario@example.com | password |
| Luigi Verdi | luigi@example.com | password |
| Anna Bianchi | anna@example.com | password |
| Paolo Neri | paolo@example.com | password |

### 2. 🏢 Customers (3)
| Name | Code | VAT Number |
|------|------|------------|
| ACME Inc | ACME | IT12345678901 |
| Tech Corp | TECH | IT98765432109 |
| Startup XYZ | XYZ | - |

### 3. 🔐 OAuth Clients (2)
| Client Name | Owner | Grant Type |
|-------------|-------|------------|
| Mario API Client | Mario Rossi | client_credentials |
| Luigi API Client | Luigi Verdi | client_credentials |

**⚠️ IMPORTANTE**: Le credenziali OAuth di Mario vengono salvate automaticamente in:
```
extras/.oauth-credentials
```

### 4. 📋 Surveys (4)
| Name | Status |
|------|--------|
| Customer Satisfaction 2025 | active |
| Employee Feedback Q1 | active |
| Product Launch Survey | draft |
| Market Research 2025 | active |

### 5. 🔗 Relazioni

**User ↔ Customer** (6 collegamenti):
```
Mario Rossi
  ├─> ACME Inc (admin)
  └─> Tech Corp (member)

Luigi Verdi
  ├─> Tech Corp (manager)
  └─> Startup XYZ (member)

Anna Bianchi
  └─> Startup XYZ (admin)

Paolo Neri
  └─> ACME Inc (viewer)
```

**Customer ↔ Survey** (5 collegamenti):
```
Customer Satisfaction 2025
  ├─> ACME Inc
  └─> Tech Corp

Employee Feedback Q1
  ├─> Tech Corp
  └─> Startup XYZ

Product Launch Survey
  └─> ACME Inc
```

---

## 🧪 Test dello Script Automatico

### 1. Verifica Credenziali Generate

```bash
cat extras/.oauth-credentials
```

Output:
```ini
# OAuth Client Credentials (generato da ClientOAuthSeeder)
# Owner: Mario Rossi (mario@example.com)
CLIENT_ID=0199c0ad-608c-7318-82a5-aa5523f330a8
CLIENT_SECRET=kucWz0ESlSszTaCkltqMtF2y6dtJgfuQSHrffHNr
BASE_URL=http://127.0.0.1:8000
```

### 2. Avvia il Server

```bash
php artisan serve
```

### 3. Esegui lo Script di Test (Multi-Language)

Scegli il linguaggio che preferisci:

```bash
# In un altro terminale

# PHP
php extras/create_survey_contacts.php

# Node.js (richiede Node 18+)
node extras/create_survey_contacts.js

# Python (richiede requests: pip install requests)
python3 extras/create_survey_contacts.py
```

**Output Atteso (tutti i linguaggi):**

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

**Nota:** Tutti gli script caricano automaticamente le credenziali da `extras/.oauth-credentials` - **nessuna configurazione manuale richiesta!**

---

## 🔧 Comandi Utili

### Reset Completo

```bash
# ⚠️ Database è persistente! NON usare migrate:fresh
# Se davvero necessario resettare (ULTIMA risorsa):
rm database/database.sqlite
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan passport:keys --force

# Vedi docs/DATABASE-PERSISTENT-PHILOSOPHY.md per dettagli
```

### Verifica Dati Creati

```bash
php artisan tinker
```

```php
// Conta entities
User::count()          // 4
Customer::count()      // 3
Survey::count()        // 4

// Verifica OAuth Client di Mario
$mario = User::where('email', 'mario@example.com')->first();
$marioClient = $mario->clients()->first();

echo "Client ID: {$marioClient->id}\n";
echo "Client Name: {$marioClient->name}\n";
echo "Owner: {$marioClient->owner->name}\n";

// Verifica Survey 1 (Customer Satisfaction)
$survey = Survey::find(1);
echo "Survey: {$survey->name}\n";
echo "Customers: " . $survey->customers->pluck('name')->implode(', ') . "\n";

exit
```

### Seeders Singoli

```bash
# Esegui solo un seeder specifico
php artisan db:seed --class=UserSeeder
php artisan db:seed --class=CustomerSeeder
php artisan db:seed --class=ClientOAuthSeeder
php artisan db:seed --class=SurveySeeder
php artisan db:seed --class=SurveyCustomerSeeder
```

---

## 📊 Architettura dei Dati

### Catena di Ownership

```
User (Mario Rossi)
  │
  ├─> OAuth Client (Mario API Client)
  │    └─> Access Token (via client_credentials)
  │
  └─> Customer (ACME Inc, Tech Corp)
       └─> Survey (Customer Satisfaction, Product Launch, Employee Feedback)
            └─> Contact (Mario Rossi, Luigi Verdi, Anna Bianchi)
```

### Policy di Accesso

Lo script `create_survey_contacts.php` utilizza il **Client OAuth di Mario** per creare contatti.

**✅ Mario può creare contatti per:**
- Survey #1 (Customer Satisfaction) - Via ACME Inc + Tech Corp
- Survey #3 (Product Launch) - Via ACME Inc

**❌ Mario NON può creare contatti per:**
- Survey #2 (Employee Feedback) - Solo via Tech Corp, ma Mario è solo "member"
- Survey #4 (Market Research) - Nessun customer in comune

---

## 🐛 Troubleshooting

### Errore: "invalid_client"

**Causa**: Credenziali OAuth non corrispondono al database.

**Fix**:
```bash
# ⚠️ NON usare migrate:fresh!
# Rigenera SOLO keys se necessario
php artisan passport:keys --force

# Le credenziali sono SEMPRE in extras/.oauth-credentials
# Database è persistente, dati già presenti
cat extras/.oauth-credentials
```

### Errore: "Client non ha un owner associato"

**Causa**: Il client OAuth non ha un owner (impossibile con i seeder, ma può succedere se crei client manualmente).

**Fix**:
```bash
php artisan tinker
```

```php
$client = DB::table('oauth_clients')->where('id', 'CLIENT_ID')->first();
DB::table('oauth_clients')
    ->where('id', $client->id)
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,  // ID di Mario
    ]);
```

### Errore: "Survey non trovato"

**Causa**: Il survey_id nello script non esiste.

**Fix**:
```bash
php artisan tinker
```

```php
Survey::pluck('name', 'id');  // Mostra tutti i survey disponibili
exit
```

Aggiorna `extras/create_survey_contacts.php`:
```php
$surveyId = 1;  // ID corretto
```

### Errore: "Non hai il permesso per questo survey"

**Causa**: Il client OAuth non ha accesso al survey specificato.

**Fix**: Verifica ownership:
```bash
php artisan tinker
```

```php
$survey = Survey::find(1);
$mario = User::where('email', 'mario@example.com')->first();

// Survey customers
echo "Survey customers: " . $survey->customers->pluck('name')->implode(', ') . "\n";

// Mario customers
echo "Mario customers: " . $mario->customers->pluck('name')->implode(', ') . "\n";

// Check intersection
$common = $mario->customers->pluck('id')->intersect($survey->customers->pluck('id'));
echo "In comune: " . ($common->isNotEmpty() ? 'SÌ' : 'NO') . "\n";

exit
```

---

## 📚 Documentazione Correlata

### Setup & Configuration
- [README.md](./README.md) - Panoramica progetto
- [quick-start.md](./quick-start.md) - Setup manuale (senza seeder)
- [seeders-guide.md](./seeders-guide.md) - Dettagli sui seeder

### Testing
- [api-testing.md](./api-testing.md) - Test API dettagliato
- [TESTING.md](./TESTING.md) - Test automatizzati con Pest

### Troubleshooting
- [common-errors.md](./common-errors.md) - Errori comuni e fix
- [oauth-client-owner-requirement.md](./oauth-client-owner-requirement.md) - Requisito owner per client

### Architecture
- [customer-architecture.md](./customer-architecture.md) - Architettura Customer
- [survey-contacts-api.md](./survey-contacts-api.md) - API Survey e Contacts
- [ownership-chain.md](./ownership-chain.md) - Catena ownership

---

## ✅ Checklist Post-Installazione

- [ ] `composer install` completato senza errori
- [ ] `.env` configurato con `APP_KEY` generata
- [ ] Database SQLite creati (database.sqlite, testing.sqlite)
- [ ] `php artisan migrate` eseguito con successo (SOLO prima volta)
- [ ] `php artisan db:seed` eseguito con successo (SOLO prima volta)
- [ ] `php artisan passport:keys` eseguito senza errori
- [ ] File `extras/.oauth-credentials` creato e contiene credenziali
- [ ] `php artisan serve` avvia il server su http://127.0.0.1:8000
- [ ] `php extras/create_survey_contacts.php` funziona e crea contatti
- [ ] `composer test` esegue tutti i test con successo

---

## 🎯 Next Steps

Dopo il setup automatico, puoi:

1. **Esplorare i dati creati**: `php artisan tinker`
2. **Testare le API**: Usa lo script `extras/create_survey_contacts.php`
3. **Leggere la documentazione**: Inizia da [survey-contacts-api.md](./survey-contacts-api.md)
4. **Scrivere test**: Vedi [TESTING.md](./TESTING.md)
5. **Customizzare i seeder**: Aggiungi dati personalizzati in `database/seeders/`

---

## 💡 Vantaggi Setup Automatico

✅ **Veloce**: 5 minuti vs 30+ minuti manuale
✅ **Consistente**: Sempre gli stessi dati di test
✅ **Riproducibile**: Funziona su qualsiasi installazione
✅ **Documentato**: Ogni seeder è auto-documentato
✅ **Testabile**: Ideale per CI/CD e demo

---

**Setup completato!** 🎉

Il progetto è pronto per lo sviluppo. Per domande o problemi, consulta [common-errors.md](./common-errors.md).
