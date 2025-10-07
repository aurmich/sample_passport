# 🏢 Architettura Customer - Many-to-Many

## 🎯 Nuova Architettura Corretta

### Relazioni Many-to-Many

```
┌─────────────────────────────────────────────┐
│  USER                                       │
│  - Un User ha MOLTI Customers              │
│  - Tabella: users                           │
└──────────┬──────────────────────────────────┘
           │
           │ Many-to-Many (pivot: customer_user)
           │
           ▼
┌─────────────────────────────────────────────┐
│  CUSTOMER                                   │
│  - Un Customer ha MOLTI Users               │
│  - Un Customer ha MOLTI Surveys             │
│  - Tabella: customers                       │
└──────────┬──────────────────────────────────┘
           │
           │ Many-to-Many (pivot: customer_survey)
           │
           ▼
┌─────────────────────────────────────────────┐
│  SURVEY                                     │
│  - Un Survey ha MOLTI Customers             │
│  - Un Survey ha MOLTI Contacts              │
│  - Tabella: surveys                         │
└──────────┬──────────────────────────────────┘
           │
           │ One-to-Many
           │
           ▼
┌─────────────────────────────────────────────┐
│  CONTACT                                    │
│  - Un Contact appartiene a UN Survey        │
│  - Tabella: contacts                        │
└─────────────────────────────────────────────┘
```

## 📊 Database Schema

### 1. users
```sql
CREATE TABLE users (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

### 2. customers (NUOVO)
```sql
CREATE TABLE customers (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    code VARCHAR(50) UNIQUE,
    vat_number VARCHAR(50),
    email VARCHAR(255),
    phone VARCHAR(50),
    address TEXT,
    city VARCHAR(100),
    country VARCHAR(100),
    status VARCHAR(50) DEFAULT 'active',
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

**Descrizione:**
- **Customer** = Azienda/Cliente/Organizzazione
- Può avere più utenti collegati (dipendenti, amministratori, etc.)
- Può avere più survey collegati

### 3. customer_user (Pivot Table - Many-to-Many)
```sql
CREATE TABLE customer_user (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    customer_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    role VARCHAR(50),               -- es: 'admin', 'member', 'viewer'
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY unique_customer_user (customer_id, user_id)
);
```

**Relazione:**
- **User** ↔ **Customer** (many-to-many)
- Un user può appartenere a più customers
- Un customer può avere più users
- Pivot table con campo `role` aggiuntivo

### 4. surveys (aggiornata)
```sql
CREATE TABLE surveys (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    client_id UUID,                 -- OAuth Client (per autenticazione API)
    status VARCHAR(255) DEFAULT 'active',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (client_id) REFERENCES oauth_clients(id) ON DELETE SET NULL
);
```

**Nota:** `client_id` è opzionale - Survey può esistere senza Client OAuth

### 5. customer_survey (Pivot Table - Many-to-Many)
```sql
CREATE TABLE customer_survey (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    customer_id BIGINT NOT NULL,
    survey_id BIGINT NOT NULL,
    assigned_at TIMESTAMP,
    completed_at TIMESTAMP,
    status VARCHAR(50) DEFAULT 'active',
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE,
    UNIQUE KEY unique_customer_survey (customer_id, survey_id)
);
```

**Relazione:**
- **Customer** ↔ **Survey** (many-to-many)
- Un customer può avere più surveys
- Un survey può essere assegnato a più customers
- Pivot con metadati (assigned_at, completed_at, status)

### 6. contacts (invariata)
```sql
CREATE TABLE contacts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    survey_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50),
    data JSON,
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    
    FOREIGN KEY (survey_id) REFERENCES surveys(id) ON DELETE CASCADE
);
```

## 🏗️ Models Eloquent

### User Model

```php
class User extends Authenticatable
{
    /**
     * User appartiene a molti Customers (many-to-many).
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * User possiede Clients OAuth (per API).
     */
    public function clients(): MorphMany
    {
        return $this->morphMany(Client::class, 'owner');
    }
}
```

### Customer Model (NUOVO)

```php
class Customer extends Model
{
    protected $fillable = [
        'name',
        'code',
        'vat_number',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'status',
    ];

    /**
     * Customer ha molti Users (many-to-many).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Customer ha molti Surveys (many-to-many).
     */
    public function surveys(): BelongsToMany
    {
        return $this->belongsToMany(Survey::class)
            ->withPivot('assigned_at', 'completed_at', 'status')
            ->withTimestamps();
    }
}
```

### Survey Model (aggiornato)

```php
class Survey extends Model
{
    protected $fillable = [
        'name',
        'description',
        'client_id',  // Opzionale - per OAuth API
        'status',
    ];

    /**
     * Survey appartiene a molti Customers (many-to-many).
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class)
            ->withPivot('assigned_at', 'completed_at', 'status')
            ->withTimestamps();
    }

    /**
     * Survey ha molti Contacts.
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * Survey può avere un Client OAuth (opzionale).
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }
}
```

### Contact Model (invariato)

```php
class Contact extends Model
{
    protected $fillable = [
        'survey_id',
        'name',
        'email',
        'phone',
        'data',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    /**
     * Contact appartiene a un Survey.
     */
    public function survey(): BelongsTo
    {
        return $this->belongsTo(Survey::class);
    }
}
```

## 🔐 Authorization & Policy

### CustomerPolicy

```php
class CustomerPolicy
{
    /**
     * User può vedere un Customer se ne fa parte.
     */
    public function view(User $user, Customer $customer): bool
    {
        return $user->customers->contains($customer);
    }

    /**
     * User può aggiornare un Customer se ha ruolo 'admin'.
     */
    public function update(User $user, Customer $customer): bool
    {
        $pivot = $customer->users()->wherePivot('user_id', $user->id)->first()?->pivot;
        
        return $pivot && $pivot->role === 'admin';
    }
}
```

### SurveyPolicy (aggiornata)

```php
class SurveyPolicy
{
    /**
     * User può creare contatti per un Survey se:
     * - Ha accesso al Survey tramite uno dei suoi Customers
     * - Ha permessi sufficienti nel Customer
     */
    public function createContacts(User $user, Survey $survey): bool
    {
        // Trova customers comuni tra User e Survey
        $userCustomers = $user->customers->pluck('id');
        $surveyCustomers = $survey->customers->pluck('id');
        
        // User e Survey devono avere almeno 1 customer in comune
        return $userCustomers->intersect($surveyCustomers)->isNotEmpty();
    }
}
```

## 📈 Scenari d'Uso

### Scenario 1: User Lavora per Più Aziende

```php
// Mario lavora per 2 aziende
$mario = User::create(['name' => 'Mario', 'email' => 'mario@example.com']);

$acmeInc = Customer::create(['name' => 'ACME Inc', 'code' => 'ACME']);
$techCorp = Customer::create(['name' => 'Tech Corp', 'code' => 'TECH']);

// Mario è admin di ACME, member di Tech Corp
$mario->customers()->attach($acmeInc, ['role' => 'admin']);
$mario->customers()->attach($techCorp, ['role' => 'member']);

// Verifica
$mario->customers; // Collection: [ACME Inc, Tech Corp]
```

### Scenario 2: Customer Ha Più Users

```php
// ACME Inc ha 3 dipendenti
$acme = Customer::find(1);

$admin = User::create(['name' => 'Admin', 'email' => 'admin@acme.com']);
$manager = User::create(['name' => 'Manager', 'email' => 'manager@acme.com']);
$viewer = User::create(['name' => 'Viewer', 'email' => 'viewer@acme.com']);

$acme->users()->attach($admin, ['role' => 'admin']);
$acme->users()->attach($manager, ['role' => 'manager']);
$acme->users()->attach($viewer, ['role' => 'viewer']);

// Verifica
$acme->users; // Collection: [Admin, Manager, Viewer]
```

### Scenario 3: Survey Assegnato a Più Customers

```php
// Survey "Customer Satisfaction 2025" per 3 aziende
$survey = Survey::create(['name' => 'Customer Satisfaction 2025']);

$acme = Customer::find(1);
$techCorp = Customer::find(2);
$startupXyz = Customer::find(3);

$survey->customers()->attach($acme, ['assigned_at' => now()]);
$survey->customers()->attach($techCorp, ['assigned_at' => now()]);
$survey->customers()->attach($startupXyz, ['assigned_at' => now()]);

// Verifica
$survey->customers; // Collection: [ACME Inc, Tech Corp, Startup XYZ]
```

### Scenario 4: Customer Ha Più Surveys

```php
// ACME ha 3 surveys diversi
$acme = Customer::find(1);

$satisfaction = Survey::create(['name' => 'Customer Satisfaction']);
$employee = Survey::create(['name' => 'Employee Feedback']);
$product = Survey::create(['name' => 'Product Review']);

$acme->surveys()->attach($satisfaction);
$acme->surveys()->attach($employee);
$acme->surveys()->attach($product);

// Verifica
$acme->surveys; // Collection: [Customer Satisfaction, Employee Feedback, Product Review]
```

## 🔍 Query Complesse

### Trovare tutti i Surveys di uno User

```php
$user = User::find(1);

// Via customers
$surveys = $user->customers()
    ->with('surveys')
    ->get()
    ->pluck('surveys')
    ->flatten()
    ->unique('id');

// O via query builder
$surveys = Survey::whereHas('customers', function ($query) use ($user) {
    $query->whereIn('customers.id', $user->customers->pluck('id'));
})->get();
```

### Verificare Accesso User a Survey

```php
$user = User::find(1);
$survey = Survey::find(5);

// User ha accesso al survey?
$hasAccess = $user->customers()
    ->whereHas('surveys', function ($query) use ($survey) {
        $query->where('surveys.id', $survey->id);
    })
    ->exists();
```

### Trovare Users di un Survey (tramite Customers)

```php
$survey = Survey::find(5);

// Tutti gli users che hanno accesso tramite i loro customers
$users = User::whereHas('customers', function ($query) use ($survey) {
    $query->whereHas('surveys', function ($q) use ($survey) {
        $q->where('surveys.id', $survey->id);
    });
})->get();
```

## 🎯 Authorization Flow (API)

### Con OAuth2 Client Credentials

```
1. User crea Client OAuth (setta owner_id/owner_type)
   └─> oauth_clients: owner_id = user.id

2. Client ottiene token OAuth2
   └─> Authorization: Bearer {token}

3. Client fa richiesta API per Survey
   POST /api/surveys/5/contacts

4. Backend:
   a) Identifica Client autenticato
   b) Risale allo User (client.owner)
   c) Verifica: User appartiene a Customer che ha il Survey?
   d) Se SI → autorizzato
```

**Flow Dettagliato:**
```php
// 1. Client autenticato
$client = Auth::guard('api')->client();

// 2. Risali allo User
$user = $client->owner;

// 3. Trova Survey
$survey = Survey::find(5);

// 4. Policy Check
// User ha accesso al Survey tramite i suoi Customers?
$userCustomers = $user->customers->pluck('id');
$surveyCustomers = $survey->customers->pluck('id');
$hasAccess = $userCustomers->intersect($surveyCustomers)->isNotEmpty();
```

## 📝 Pivot Tables Metadata

### customer_user (User-Customer)

**Campi Pivot:**
- `role`: Ruolo dello User nel Customer ('admin', 'manager', 'member', 'viewer')
- `created_at`: Quando lo User è stato aggiunto al Customer
- `updated_at`: Ultima modifica

**Utilizzo:**
```php
// Accesso pivot
$user->customers()->first()->pivot->role;  // 'admin'

// Query con pivot
$admins = $customer->users()->wherePivot('role', 'admin')->get();

// Sync con pivot
$customer->users()->sync([
    1 => ['role' => 'admin'],
    2 => ['role' => 'member'],
]);
```

### customer_survey (Customer-Survey)

**Campi Pivot:**
- `assigned_at`: Quando il Survey è stato assegnato al Customer
- `completed_at`: Quando il Customer ha completato il Survey
- `status`: Stato ('active', 'completed', 'archived')
- `created_at` / `updated_at`

**Utilizzo:**
```php
// Accesso pivot
$customer->surveys()->first()->pivot->assigned_at;

// Query con pivot
$activeSurveys = $customer->surveys()
    ->wherePivot('status', 'active')
    ->get();

// Attach con pivot
$customer->surveys()->attach($survey, [
    'assigned_at' => now(),
    'status' => 'active',
]);
```

## 🎓 Casi d'Uso Pratici

### Caso 1: Multi-Tenant SaaS

```
- SaaS Platform per gestione surveys
- Ogni Customer = un'azienda cliente
- Ogni azienda ha più dipendenti (Users)
- Ogni azienda ha più surveys
- Surveys possono essere condivisi tra customers
```

### Caso 2: Ricerche di Mercato

```
- Survey "Market Research Q1 2025"
- Assegnato a 10 customers diversi
- Ogni customer ha team di 5-10 persone
- Tutti possono creare contatti per il survey comune
```

### Caso 3: Employee Feedback

```
- Customer "ACME Inc" ha 50 dipendenti
- Survey "Employee Satisfaction 2025"
- Solo dipendenti ACME possono partecipare
- Survey esclusivo per quel customer
```

## 🔒 Authorization Levels

### Livello 1: Customer Membership

```php
// User deve appartenere al Customer
$user->customers->contains($customer);
```

### Livello 2: Customer Role

```php
// User deve avere ruolo specifico nel Customer
$pivot = $customer->users()->find($user->id)->pivot;
$pivot->role === 'admin';
```

### Livello 3: Survey Access

```php
// User ha accesso al Survey tramite Customer?
$hasAccess = $user->customers()
    ->whereHas('surveys', fn($q) => $q->where('surveys.id', $survey->id))
    ->exists();
```

## 📚 Vantaggi Architettura Many-to-Many

### Flessibilità ✅
- User può lavorare per più aziende
- Survey può essere condiviso tra customers
- Scalabilità enterprise

### Separazione Concetti ✅
- **User**: persona fisica
- **Customer**: azienda/organizzazione
- **Survey**: questionario
- **Contact**: risposta al survey

### Multi-Tenancy ✅
- Isolamento dati per customer
- Condivisione quando necessaria
- Permessi granulari

## 🚀 Migrazioni Necessarie

```bash
php artisan make:model Customer -m
php artisan make:migration create_customer_user_table
php artisan make:migration create_customer_survey_table
php artisan make:migration modify_surveys_table_remove_direct_customer_id
```

## 📊 Confronto Prima/Dopo

### ❌ PRIMA (Lineare)
```
User → Client → Survey → Contacts
(ownership lineare)
```

**Problemi:**
- User può avere solo 1 "contesto"
- Survey può appartenere solo a 1 "owner"
- Nessuna condivisione

### ✅ DOPO (Many-to-Many)
```
User ↔ Customer ↔ Survey → Contacts
(relazioni flessibili)
```

**Vantaggi:**
- User può appartenere a N customers
- Survey può essere di N customers
- Condivisione e collaborazione

## 🎯 Prossimi Passi

1. ✅ **Studiare e documentare** (questo file)
2. Creare Model Customer
3. Creare migrations per pivot tables
4. Aggiornare Survey model (rimuovere client_id, aggiungere many-to-many)
5. Aggiornare Policy per verificare tramite Customer
6. Aggiornare Controller
7. Aggiornare Test
8. Aggiornare API endpoints

---

*Documentazione architettura Customer completata - pronto per implementazione*

