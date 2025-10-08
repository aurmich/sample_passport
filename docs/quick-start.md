# Quick Start - Setup Completo Progetto

Guida rapida per configurare il progetto da zero e iniziare a usare le API.

---

## 📋 Prerequisiti

- PHP 8.2+
- Composer
- SQLite (o altro database)
- Git

---

## 🚀 Setup Iniziale

### 1. Installazione Dipendenze

```bash
cd /var/www/_bases/passporttest
composer install
```

### 2. Configurazione Ambiente

```bash
# Copia file .env
cp .env.example .env

# Genera APP_KEY
php artisan key:generate
```

### 3. Database

```bash
# Crea database SQLite
touch database/database.sqlite
touch database/testing.sqlite

# Esegui migrazioni
php artisan migrate
```

### 4. Laravel Passport

```bash
# Installa Passport (crea chiavi encryption + client default)
php artisan passport:install

# Oppure solo le chiavi
php artisan passport:keys
```

---

## 🔐 Configurazione OAuth Client

### ⚠️ IMPORTANTE: Client con Owner

**NON usare solo `php artisan passport:client --client`** - crea client senza owner e molte API falliranno.

### Metodo Raccomandato

```bash
# Step 1: Crea un utente (se non esiste)
php artisan tinker
```

```php
// In tinker:
$user = User::create([
    'name' => 'API Admin',
    'email' => 'admin@example.com',
    'password' => bcrypt('password'),
]);

echo "User ID: {$user->id}\n";
exit
```

```bash
# Step 2: Crea client OAuth con owner
php artisan tinker
```

```php
// In tinker:
$clientRepo = app(\Laravel\Passport\ClientRepository::class);
$client = $clientRepo->create(
    userId: 1,  // ID dell'utente creato sopra
    name: 'Production API Client',
    redirect: '',
    personalAccess: false,
    password: false,
    confidential: true
);

echo "✅ Client creato!\n";
echo "Client ID: {$client->id}\n";
echo "Secret: {$client->secret}\n";
echo "Owner: User #{$client->user_id}\n";

// ⚠️ SALVA QUESTE CREDENZIALI - non verranno mostrate di nuovo!
exit
```

### Alternativa: Assegna Owner Dopo

Se hai già un client senza owner:

```bash
php artisan tinker
```

```php
// Trova/crea user
$user = User::firstOrCreate(
    ['email' => 'admin@example.com'],
    ['name' => 'Admin', 'password' => bcrypt('password')]
);

// Assegna owner al client esistente
DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID-HERE')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => $user->id,
    ]);

echo "✅ Owner assegnato!\n";
exit
```

---

## 📊 Setup Survey e Customers

### 1. Crea Customers

```bash
php artisan tinker
```

```php
// Crea customers di esempio
$customers = [
    ['name' => 'ACME Inc', 'description' => 'Tech company'],
    ['name' => 'Tech Corp', 'description' => 'Software house'],
    ['name' => 'Startup XYZ', 'description' => 'Innovation startup'],
];

foreach ($customers as $data) {
    DB::table('customers')->insert([
        'name' => $data['name'],
        'description' => $data['description'],
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

echo "✅ 3 customers creati\n";
exit
```

### 2. Assegna Customers all'Utente

```bash
php artisan tinker
```

```php
// Assegna tutti i customers all'utente
$userId = 1;  // ID del tuo user
$customerIds = DB::table('customers')->pluck('id');

foreach ($customerIds as $customerId) {
    DB::table('customer_user')->insert([
        'user_id' => $userId,
        'customer_id' => $customerId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

echo "✅ Customers assegnati all'user {$userId}\n";
exit
```

### 3. Crea Survey

```bash
php artisan tinker
```

```php
// Crea un survey
$clientId = 'YOUR-CLIENT-ID-HERE';  // ID del client OAuth creato prima

$surveyId = DB::table('surveys')->insertGetId([
    'name' => 'Customer Satisfaction 2025',
    'description' => 'Survey soddisfazione clienti Q1 2025',
    'client_id' => $clientId,
    'status' => 'active',
    'created_at' => now(),
    'updated_at' => now(),
]);

echo "✅ Survey creato con ID: {$surveyId}\n";

// Assegna customers al survey
$customerIds = [1, 2];  // IDs dei customers ACME Inc e Tech Corp
foreach ($customerIds as $customerId) {
    DB::table('customer_survey')->insert([
        'customer_id' => $customerId,
        'survey_id' => $surveyId,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

echo "✅ Customers assegnati al survey\n";
exit
```

---

## ✅ Verifica Setup

### Verifica Completa

```bash
php artisan tinker
```

```php
// 1. Verifica User
$user = User::find(1);
echo "User: {$user->name} ({$user->email})\n";

// 2. Verifica Client OAuth
$client = DB::table('oauth_clients')->where('owner_id', 1)->first();
echo "Client: {$client->name} (ID: {$client->id})\n";
echo "Owner: User #{$client->owner_id}\n";

// 3. Verifica Customers dell'user
$userCustomers = DB::table('customer_user')
    ->join('customers', 'customers.id', '=', 'customer_user.customer_id')
    ->where('customer_user.user_id', 1)
    ->pluck('customers.name');
echo "User customers: " . $userCustomers->implode(', ') . "\n";

// 4. Verifica Survey
$survey = DB::table('surveys')->first();
echo "Survey: {$survey->name} (ID: {$survey->id})\n";
echo "Owner Client: {$survey->client_id}\n";

// 5. Verifica Customers del survey
$surveyCustomers = DB::table('customer_survey')
    ->join('customers', 'customers.id', '=', 'customer_survey.customer_id')
    ->where('customer_survey.survey_id', $survey->id)
    ->pluck('customers.name');
echo "Survey customers: " . $surveyCustomers->implode(', ') . "\n";

exit
```

**Output Atteso:**
```
User: API Admin (admin@example.com)
Client: Production API Client (ID: 0199c091-2308-71ff-811a-747f2410b71c)
Owner: User #1
User customers: ACME Inc, Tech Corp, Startup XYZ
Survey: Customer Satisfaction 2025 (ID: 1)
Owner Client: 0199c091-2308-71ff-811a-747f2410b71c
Survey customers: ACME Inc, Tech Corp
```

---

## 🧪 Test API

### 1. Configura Script

Modifica `extras/create_survey_contacts.php`:

```php
// Inserisci le tue credenziali
$clientId = 'YOUR-CLIENT-ID';      // Dal setup OAuth
$clientSecret = 'YOUR-SECRET';      // Dal setup OAuth
$baseUrl = 'http://127.0.0.1:8000';
$surveyId = 1;                      // ID del survey creato
```

### 2. Avvia Server

```bash
php artisan serve
```

### 3. Esegui Script

```bash
# In un altro terminale
php extras/create_survey_contacts.php
```

**Output Atteso:**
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
    "user_id": 1,
    "contacts_created": 3,
    ...
}
```

---

## 🐛 Troubleshooting

### Errore: "Client non ha un owner associato"

```bash
php artisan tinker
DB::table('oauth_clients')
    ->where('id', 'CLIENT_ID')
    ->update(['owner_type' => 'App\\Models\\User', 'owner_id' => 1]);
```

Vedi: [`oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md)

---

### Errore: "invalid_client"

Verifica credenziali:
```bash
php artisan tinker
DB::table('oauth_clients')->select('id', 'name')->get();
```

Ricrea client se necessario (vedi sezione "Configurazione OAuth Client").

---

### Errore: "Non hai il permesso"

Verifica ownership:
```bash
php artisan tinker

# Survey owner
$survey = DB::table('surveys')->find(1);
echo "Survey client_id: {$survey->client_id}\n";

# Client nel database
$client = DB::table('oauth_clients')->find('YOUR-CLIENT-ID');
echo "Your client_id: {$client->id}\n";

# Devono coincidere!
```

---

### Errore: "Non hai customers in comune"

Assegna customers:
```bash
php artisan tinker

# Verifica customers mancanti
$userId = 1;
$surveyId = 1;

$userCustomers = DB::table('customer_user')
    ->where('user_id', $userId)
    ->pluck('customer_id')
    ->toArray();
    
$surveyCustomers = DB::table('customer_survey')
    ->where('survey_id', $surveyId)
    ->pluck('customer_id')
    ->toArray();

echo "User customers: " . json_encode($userCustomers) . "\n";
echo "Survey customers: " . json_encode($surveyCustomers) . "\n";

// Assegna customer mancanti
foreach ($surveyCustomers as $customerId) {
    if (!in_array($customerId, $userCustomers)) {
        DB::table('customer_user')->insert([
            'user_id' => $userId,
            'customer_id' => $customerId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        echo "Assigned customer {$customerId} to user {$userId}\n";
    }
}
```

---

## 📚 Documentazione Completa

### Setup & Configuration
- [README.md](./README.md) - Panoramica progetto
- [api-testing.md](./api-testing.md) - Test API dettagliato
- [common-errors.md](./common-errors.md) - Errori comuni e fix

### OAuth & Authentication
- [oauth-client-owner-requirement.md](./oauth-client-owner-requirement.md) - ⚠️ CRITICO
- [passport-oauth-clients.md](./passport-oauth-clients.md) - Tabella oauth_clients completa
- [client-owner-relationship.md](./client-owner-relationship.md) - Relazione polimorfica

### Architecture
- [survey-contacts-api.md](./survey-contacts-api.md) - API Survey e Contacts
- [ownership-chain.md](./ownership-chain.md) - Catena ownership
- [customer-architecture.md](./customer-architecture.md) - Architettura Customer

---

## ⚡ Comandi Utili

```bash
# Development
php artisan serve                      # Avvia server
php artisan tinker                     # Console interattiva
php artisan route:list                 # Lista route

# Database
php artisan migrate                    # Esegui migrations (SOLO prima volta)
php artisan db:seed                    # Esegui seeders (SOLO prima volta)
# ⚠️ Database è persistente, MAI usare migrate:fresh!

# Passport
php artisan passport:install           # Setup Passport completo
php artisan passport:keys --force      # Rigenera chiavi encryption
php artisan passport:client --client   # Crea client (poi assegna owner!)

# Testing
composer test                          # Esegui test Pest
composer phpstan                       # Analisi statica
composer analyse                       # Analisi completa

# Debug
tail -f storage/logs/laravel.log       # Log in tempo reale
php artisan optimize:clear             # Pulisci tutte le cache
```

---

## 🎯 Next Steps

Dopo il setup completo, puoi:

1. **Esplorare le API**: Usa lo script `create_survey_contacts.php` come esempio
2. **Leggere la documentazione**: Inizia da [`survey-contacts-api.md`](./survey-contacts-api.md)
3. **Scrivere test**: Vedi [`TESTING.md`](./TESTING.md) per esempi
4. **Customizzare**: Aggiungi endpoint e logica business

---

## 💡 Tips

- **Sempre assegnare owner ai client OAuth** - Evita errori "Client non ha un owner"
- **Usare tinker per debug** - `php artisan tinker` è il tuo migliore amico
- **Verificare log** - `tail -f storage/logs/laravel.log` per errori real-time
- **Testare step by step** - Token → Survey → Permissions → Create contacts

---

**Buon lavoro!** 🚀

Per domande o problemi, consulta [`common-errors.md`](./common-errors.md).
