# 🌱 Seeders Guide - Sistema Completo

## 📋 Seeders Disponibili

### Ordine di Esecuzione

```
1. UserSeeder           → Crea 4 users
2. CustomerSeeder       → Crea 3 customers + User-Customer relations
3. ClientOAuthSeeder    → Crea 2 client OAuth per API
4. SurveySeeder         → Crea 4 surveys
5. SurveyCustomerSeeder → Collega Surveys a Customers
```

## 🚀 Quick Start

### Seeding Completo

```bash
# Ricrea database e esegui tutti i seeder
php artisan migrate && php artisan db:seed
```

**Output:**
```
✅ 4 Users creati
✅ 3 Customers creati
✅ 6 User-Customer collegamenti
✅ 2 Client OAuth creati
✅ 4 Surveys creati
✅ 5 Customer-Survey collegamenti
```

### Seeder Singoli

```bash
# Solo users
php artisan db:seed --class=UserSeeder

# Solo customers
php artisan db:seed --class=CustomerSeeder

# Solo client OAuth
php artisan db:seed --class=ClientOAuthSeeder

# Solo surveys
php artisan db:seed --class=SurveySeeder

# Solo relazioni surveys-customers
php artisan db:seed --class=SurveyCustomerSeeder
```

## 👤 UserSeeder

### Crea 4 Users

| Name | Email | Password |
|------|-------|----------|
| Mario Rossi | mario@example.com | password |
| Luigi Verdi | luigi@example.com | password |
| Anna Bianchi | anna@example.com | password |
| Paolo Neri | paolo@example.com | password |

**Utilizzo:**
```php
$mario = User::where('email', 'mario@example.com')->first();
```

## 🏢 CustomerSeeder

### Crea 3 Customers

| Name | Code | VAT | Email |
|------|------|-----|-------|
| ACME Inc | ACME | IT12345678901 | info@acme.com |
| Tech Corp | TECH | IT98765432109 | info@techcorp.com |
| Startup XYZ | XYZ | - | hello@startupxyz.com |

### Collega Users a Customers (Many-to-Many)

| Customer | Users | Ruoli |
|----------|-------|-------|
| **ACME Inc** | Mario, Paolo | admin, viewer |
| **Tech Corp** | Mario, Luigi | member, manager |
| **Startup XYZ** | Luigi, Anna | member, admin |

**Relazioni create:** 6 collegamenti in `customer_user`

**Utilizzo:**
```php
$acme = Customer::where('code', 'ACME')->first();
$mario = $acme->users()->wherePivot('role', 'admin')->first();
```

## 🔐 ClientOAuthSeeder

### Crea 2 Client OAuth

| Client Name | Owner | Grant Type |
|-------------|-------|------------|
| Mario API Client | Mario Rossi | client_credentials |
| Luigi API Client | Luigi Verdi | client_credentials |

**IMPORTANTE:** Il seeder mostra `client_id` e `client_secret` di Mario per lo script `extras/`.

**Utilizzo API:**
```bash
# Ottieni token
curl -X POST http://localhost:8000/oauth/token \
  -d "grant_type=client_credentials" \
  -d "client_id={CLIENT_ID}" \
  -d "client_secret={CLIENT_SECRET}"
```

## 📋 SurveySeeder

### Crea 4 Surveys

| Name | Description | Status |
|------|-------------|--------|
| Customer Satisfaction 2025 | Survey soddisfazione clienti Q1 | active |
| Employee Feedback Q1 | Feedback dipendenti | active |
| Product Launch Survey | Survey lancio prodotto | draft |
| Market Research 2025 | Ricerca mercato tech | active |

**Note:** `client_id` è NULL (opzionale)

## 📊 SurveyCustomerSeeder

### Collega Surveys a Customers (Many-to-Many)

| Survey | Customers | Tipo |
|--------|-----------|------|
| **Customer Satisfaction 2025** | ACME Inc, Tech Corp | Condiviso |
| **Employee Feedback Q1** | Tech Corp, Startup XYZ | Condiviso |
| **Product Launch Survey** | ACME Inc | Esclusivo |

**Pivot data:**
- `assigned_at`: timestamp assegnazione
- `status`: active / completed / archived
- `completed_at`: NULL (da completare)

**Relazioni create:** 5 collegamenti in `customer_survey`

## 🎯 Scenari di Test

### Scenario 1: Mario (Multi-Customer)

```php
Mario Rossi
  ├─> ACME Inc (admin)
  │    ├─> Customer Satisfaction 2025
  │    └─> Product Launch Survey
  └─> Tech Corp (member)
       ├─> Customer Satisfaction 2025
       └─> Employee Feedback Q1
```

**Mario può operare su 3 surveys:**
- ✅ Customer Satisfaction (via ACME + Tech)
- ✅ Product Launch (via ACME)
- ✅ Employee Feedback (via Tech)

### Scenario 2: Luigi (Multi-Customer)

```php
Luigi Verdi
  ├─> Tech Corp (manager)
  │    ├─> Customer Satisfaction 2025
  │    └─> Employee Feedback Q1
  └─> Startup XYZ (member)
       └─> Employee Feedback Q1
```

**Luigi può operare su 2 surveys:**
- ✅ Customer Satisfaction (via Tech)
- ✅ Employee Feedback (via Tech + XYZ)

### Scenario 3: Anna (Single Customer)

```php
Anna Bianchi
  └─> Startup XYZ (admin)
       └─> Employee Feedback Q1
```

**Anna può operare su 1 survey:**
- ✅ Employee Feedback (via XYZ)

### Scenario 4: Paolo (Viewer)

```php
Paolo Neri
  └─> ACME Inc (viewer)
       ├─> Customer Satisfaction 2025
       └─> Product Launch Survey
```

**Paolo ha accesso read-only** (ruolo viewer)

## 🔍 Query Utili

### Trovare Surveys di uno User

```php
$mario = User::where('email', 'mario@example.com')->first();

// Via customers
$surveys = Survey::whereHas('customers', function ($query) use ($mario) {
    $query->whereIn('customers.id', $mario->customers->pluck('id'));
})->get();

echo "Mario ha accesso a {$surveys->count()} surveys";
```

### Trovare Users di un Survey

```php
$survey = Survey::where('name', 'Customer Satisfaction 2025')->first();

// Via customers
$users = User::whereHas('customers', function ($query) use ($survey) {
    $query->whereIn('customers.id', $survey->customers->pluck('id'));
})->get();

echo "{$survey->name} accessibile da {$users->count()} users";
```

### Verificare Accesso

```php
$user = User::find(1);
$survey = Survey::find(1);

// User ha accesso al survey?
$userCustomers = $user->customers->pluck('id');
$surveyCustomers = $survey->customers->pluck('id');
$hasAccess = $userCustomers->intersect($surveyCustomers)->isNotEmpty();
```

## 🧪 Testing

### Con Seeder

```bash
# 1. Fresh database con seeder
php artisan migrate && php artisan db:seed

# 2. Esegui test
php artisan test

# Output: 85 passed ✅
```

### Senza Seeder

```bash
# Test creano i propri dati (RefreshDatabase)
php artisan test

# Ogni test è isolato
```

## 📝 Personalizzazione

### Aggiungere Nuovi Users

```php
// In UserSeeder.php
$users = [
    // ... esistenti
    [
        'name' => 'Nuovo User',
        'email' => 'nuovo@example.com',
        'password' => bcrypt('password'),
    ],
];
```

### Aggiungere Nuovi Customers

```php
// In CustomerSeeder.php
$newCustomer = Customer::create([
    'name' => 'New Corp',
    'code' => 'NEW',
    'email' => 'info@newcorp.com',
    'status' => 'active',
]);

// Collega users
$newCustomer->users()->attach($mario, ['role' => 'admin']);
```

### Aggiungere Nuovi Surveys

```php
// In SurveySeeder.php
$surveys = [
    // ... esistenti
    [
        'name' => 'New Survey',
        'description' => 'Descrizione',
        'status' => 'active',
    ],
];
```

### Modificare Relazioni

```php
// In SurveyCustomerSeeder.php
// Assegna survey a nuovo customer
$newCustomer->surveys()->attach($newSurvey, [
    'assigned_at' => now(),
    'status' => 'active',
]);
```

## 🎓 Best Practices

### 1. Ordine Corretto

✅ **GIUSTO:**
```bash
UserSeeder → CustomerSeeder → ClientOAuthSeeder → SurveySeeder → SurveyCustomerSeeder
```

❌ **SBAGLIATO:**
```bash
CustomerSeeder (senza users) → Errore!
SurveyCustomerSeeder (senza surveys) → Errore!
```

### 2. Verifiche Presenza

```php
// Sempre verificare che le entità esistano
if ($user === null) {
    $this->command->error('User non trovato!');
    return;
}
```

### 3. Output Informativi

```php
// Mostrare cosa viene creato
$this->command->info('✅ Entità create');
$this->command->table(['Col1', 'Col2'], $data);
```

### 4. Idempotenza

```php
// Usa firstOrCreate per evitare duplicati
$user = User::firstOrCreate(
    ['email' => 'mario@example.com'],
    ['name' => 'Mario Rossi', 'password' => bcrypt('password')]
);
```

## 📊 Verifica Post-Seeding

### Comandi Utili

```bash
# Conta entities
php artisan tinker
>>> User::count()
=> 4
>>> Customer::count()
=> 3
>>> Survey::count()
=> 4

# Verifica relazioni
>>> User::first()->customers->pluck('name')
=> ["ACME Inc", "Tech Corp"]

>>> Customer::first()->surveys->pluck('name')
=> ["Customer Satisfaction 2025", "Product Launch Survey"]
```

## 🔗 Relazioni Create

### customer_user (6 collegamenti)

| User | Customer | Role |
|------|----------|------|
| Mario | ACME | admin |
| Mario | Tech | member |
| Luigi | Tech | manager |
| Luigi | XYZ | member |
| Anna | XYZ | admin |
| Paolo | ACME | viewer |

### customer_survey (5 collegamenti)

| Customer | Survey | Status |
|----------|--------|--------|
| ACME | Customer Satisfaction | active |
| Tech | Customer Satisfaction | active |
| Tech | Employee Feedback | active |
| XYZ | Employee Feedback | active |
| ACME | Product Launch | active |

## ✅ Conclusioni

**Seeders completi e funzionanti:**
- ✅ 5 seeders creati
- ✅ Ordine di esecuzione corretto
- ✅ Verifiche presenza entità
- ✅ Output informativi
- ✅ Dati di test realistici
- ✅ Many-to-many completi
- ✅ 85 test passing

**Sistema pronto per testing e sviluppo!** 🚀

---

*Seeders documentati - Esegui `php artisan migrate && php artisan db:seed` per iniziare*
