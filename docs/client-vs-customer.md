# Client OAuth vs Customer - Separazione Concetti

## 🎯 Due Concetti Diversi

### Client OAuth (Autenticazione API)

**Cos'è:**
- Credenziali OAuth2 per autenticazione API
- Tabella: `oauth_clients`
- Scopo: **Autenticazione Machine-to-Machine**

**Caratteristiche:**
- Appartiene a uno User (`owner_id` / `owner_type`)
- Ha `client_id` e `client_secret`
- Ottiene access token OAuth2
- Usato per **autenticare** richieste API

**Esempio:**
```php
// User crea Client OAuth per autenticarsi via API
$user = User::find(1);
$client = $user->clients()->create([
    'name' => 'Mario API Client',
    'secret' => Str::random(40),
    'grant_types' => ['client_credentials'],
]);

// Client ottiene token
POST /oauth/token { grant_type: "client_credentials", ... }

// Client usa token per chiamare API
GET /api/surveys Authorization: Bearer {token}
```

### Customer (Entità Business)

**Cos'è:**
- Azienda/Organizzazione/Cliente
- Tabella: `customers`
- Scopo: **Organizzazione dati business**

**Caratteristiche:**
- Ha molti Users (dipendenti, membri)
- Ha molti Surveys (questionari)
- NON usato per autenticazione
- Usato per **organizzare** dati

**Esempio:**
```php
// Customer = Azienda
$acme = Customer::create([
    'name' => 'ACME Inc',
    'vat_number' => 'IT12345678901',
    'email' => 'info@acme.com',
]);

// Customer ha dipendenti
$acme->users()->attach($mario, ['role' => 'admin']);
$acme->users()->attach($luigi, ['role' => 'member']);

// Customer ha surveys
$acme->surveys()->attach($satisfactionSurvey);
```

## 🏗️ Architettura Completa

```
┌──────────────┐
│    USER      │ (Persona fisica)
└──┬───────┬───┘
   │       │
   │       │ owner_id/owner_type (OAuth)
   │       ▼
   │   ┌──────────────┐
   │   │    CLIENT    │ (Credenziali OAuth)
   │   └──────────────┘
   │
   │ Many-to-Many
   ▼
┌──────────────┐
│   CUSTOMER   │ (Azienda/Org)
└──────┬───────┘
       │
       │ Many-to-Many
       ▼
   ┌──────────────┐
   │    SURVEY    │ (Questionario)
   └──────┬───────┘
          │
          │ One-to-Many
          ▼
      ┌──────────────┐
      │   CONTACT    │ (Risposta)
      └──────────────┘
```

## 📊 Tabelle Database

### Autenticazione (OAuth)
```sql
users
  └─> oauth_clients (owner_id/owner_type)
```

### Business Logic (Customers)
```sql
users ↔ customers (pivot: customer_user)
customers ↔ surveys (pivot: customer_survey)
surveys → contacts (FK: survey_id)
```

**Separazione netta!**

## 🔐 Authorization Flow Completo

### API Request con OAuth2

```
1. User autenticato possiede Client OAuth
   └─> oauth_clients: owner_id = user.id

2. Client ottiene token
   POST /oauth/token

3. Client fa richiesta API
   POST /api/surveys/5/contacts
   Authorization: Bearer {token}

4. Backend verifica:
   a) Client autenticato? ✅ (OAuth2 token)
   b) Risali allo User: $user = $client->owner
   c) User ha accesso al Survey?
      → User appartiene a Customer?
      → Customer ha il Survey?
   d) Se SI → autorizzato
```

**Pseudocodice:**
```php
// Controller
$client = Auth::guard('api')->client();  // OAuth authentication
$user = $client->owner;  // Risali allo User

// Policy verifica tramite Customer
$userCustomers = $user->customers->pluck('id');
$surveyCustomers = $survey->customers->pluck('id');
$hasAccess = $userCustomers->intersect($surveyCustomers)->isNotEmpty();
```

## 🎓 Esempi Pratici

### Setup Completo

```php
// 1. Crea User (persona)
$mario = User::create([
    'name' => 'Mario Rossi',
    'email' => 'mario@example.com',
]);

// 2. Mario crea Client OAuth (per API)
$apiClient = $mario->clients()->create([
    'name' => 'Mario Personal API Client',
    'secret' => Str::random(40),
    'grant_types' => ['client_credentials'],
]);

// 3. Mario lavora per ACME Inc (customer)
$acme = Customer::create(['name' => 'ACME Inc']);
$acme->users()->attach($mario, ['role' => 'admin']);

// 4. ACME ha un Survey
$survey = Survey::create(['name' => 'Employee Feedback']);
$acme->surveys()->attach($survey, ['assigned_at' => now()]);

// 5. Mario (via OAuth Client) crea contatti per il Survey
// - Client autenticato con token
// - User = client.owner (Mario)
// - Policy verifica: Mario → ACME → Survey? ✅
// - Autorizzato!
```

## 📋 Quando Usare Cosa

### Usa **Client OAuth** per:
- ✅ Autenticazione API
- ✅ Machine-to-Machine auth
- ✅ Token OAuth2
- ✅ Sicurezza API

### Usa **Customer** per:
- ✅ Organizzare utenti in aziende/gruppi
- ✅ Multi-tenancy
- ✅ Separazione dati business
- ✅ Permessi a livello organizzazione

### NON confondere:
- ❌ Client ≠ Customer
- ❌ Client = autenticazione
- ❌ Customer = business entity

## 🔗 Relazioni Riepilogo

| Relazione | Tipo | Pivot Table | Scopo |
|-----------|------|-------------|-------|
| User → Client | MorphMany | - | OAuth auth |
| User ↔ Customer | BelongsToMany | customer_user | Membership |
| Customer ↔ Survey | BelongsToMany | customer_survey | Assignment |
| Survey → Contact | HasMany | - | Responses |

## ✅ Checklist Implementazione

- [ ] Creare Model `Customer`
- [ ] Migration `create_customers_table`
- [ ] Migration `create_customer_user_table` (pivot)
- [ ] Migration `create_customer_survey_table` (pivot)
- [ ] Aggiornare `User` model (+ `customers()` relation)
- [ ] Aggiornare `Survey` model (+ `customers()` relation, rimuovere `client_id`)
- [ ] Creare `CustomerPolicy`
- [ ] Aggiornare `SurveyPolicy` (verifica tramite Customer)
- [ ] Aggiornare `SurveyController` (verifica Customer membership)
- [ ] Creare Seeders per dati di test
- [ ] Aggiornare Test
- [ ] Aggiornare Documentazione API

---

**Prossimo step:** Implementare l'architettura Customer dopo aver studiato e documentato

