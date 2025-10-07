# 📋 Piano Implementazione Customer Architecture

## 🎯 Obiettivo

Implementare architettura **Many-to-Many** con:
- **User** ↔ **Customer** (many-to-many)
- **Customer** ↔ **Survey** (many-to-many)

## 📚 Studio e Documentazione (✅ COMPLETATO)

### Documenti Creati

1. ✅ **`docs/customer-architecture.md`**
   - Relazioni many-to-many
   - Database schema completo
   - Models Eloquent
   - Policy authorization
   - Scenari d'uso

2. ✅ **`docs/client-vs-customer.md`**
   - Differenza Client OAuth vs Customer
   - Client = autenticazione API
   - Customer = entità business
   - Authorization flow completo

3. ✅ **`docs/IMPLEMENTATION-PLAN.md`** (questo file)
   - Piano step-by-step
   - Checklist implementazione

## 📝 Architettura Studiata

### Relazioni

```
User (persona)
  ├─> Client OAuth (autenticazione API) [MorphMany]
  └─> Customer (aziende) [BelongsToMany]
       └─> Survey (questionari) [BelongsToMany]
            └─> Contact (risposte) [HasMany]
```

### Database

```
users
oauth_clients (owner_id → users.id)
customers
customer_user (pivot: user_id, customer_id, role)
surveys
customer_survey (pivot: customer_id, survey_id, status, assigned_at, completed_at)
contacts (survey_id → surveys.id)
```

## ✅ Implementazione Step-by-Step

### Step 1: Model Customer
- [ ] Creare `app/Models/Customer.php`
- [ ] Definire `$fillable`
- [ ] Relazioni: `users()`, `surveys()`

### Step 2: Migrations

- [ ] `create_customers_table`
  - Campi: name, code, vat_number, email, phone, address, city, country, status
  
- [ ] `create_customer_user_table` (pivot)
  - Campi: customer_id, user_id, role, timestamps
  - Unique constraint: (customer_id, user_id)
  
- [ ] `create_customer_survey_table` (pivot)
  - Campi: customer_id, survey_id, assigned_at, completed_at, status, timestamps
  - Unique constraint: (customer_id, survey_id)
  
- [ ] `modify_surveys_table` (aggiornamento)
  - Rimuovere vincolo NOT NULL da `client_id`
  - Cambiare `client_id` in nullable
  - `client_id` opzionale (solo per OAuth API)

### Step 3: Models Relations

- [ ] **User Model**
  ```php
  public function customers(): BelongsToMany
  public function clients(): MorphMany  // già esistente
  ```

- [ ] **Customer Model** (nuovo)
  ```php
  public function users(): BelongsToMany
  public function surveys(): BelongsToMany
  ```

- [ ] **Survey Model**
  ```php
  public function customers(): BelongsToMany
  public function contacts(): HasMany  // già esistente
  public function client(): BelongsTo  // già esistente, ora opzionale
  ```

### Step 4: Policies

- [ ] **CustomerPolicy** (nuovo)
  ```php
  public function view(User $user, Customer $customer): bool
  public function update(User $user, Customer $customer): bool
  ```

- [ ] **SurveyPolicy** (aggiornare)
  ```php
  public function createContacts(User $user, Survey $survey): bool
  {
      // Verifica tramite Customer membership
      $userCustomers = $user->customers->pluck('id');
      $surveyCustomers = $survey->customers->pluck('id');
      return $userCustomers->intersect($surveyCustomers)->isNotEmpty();
  }
  ```

### Step 5: Controllers

- [ ] **SurveyController** (aggiornare)
  ```php
  // $user = $client->owner; (già fatto)
  // Policy verifica tramite Customer
  if (!Gate::forUser($user)->allows('createContacts', $survey)) {
      // 403: User non ha accesso al Survey tramite i suoi Customers
  }
  ```

### Step 6: Seeders

- [ ] **CustomerSeeder**
  - Creare 3-5 customers di test
  - Assegnare users ai customers con ruoli diversi

- [ ] **CustomerSurveySeeder**
  - Assegnare surveys ai customers
  - Testare many-to-many

### Step 7: Tests

- [ ] **CustomerModelTest**
  - Test relazioni many-to-many
  - Test pivot data

- [ ] **CustomerPolicyTest**
  - Test membership
  - Test roles

- [ ] **SurveyContactsTest** (aggiornare)
  - Test autorizzazione tramite Customer
  - User1 in Customer A → Survey di Customer A ✅
  - User1 in Customer A → Survey di Customer B ❌

### Step 8: Documentazione API

- [ ] Aggiornare `docs/survey-contacts-api.md`
- [ ] Documentare nuove relazioni
- [ ] Esempi con Customer

## 🔍 Verifiche Post-Implementazione

- [ ] Tutti i test passano
- [ ] Zero errori linting
- [ ] PHPStan compliant
- [ ] Documentazione completa
- [ ] Script `extras/create_survey_contacts.php` funzionante

## 📊 Metriche Attese

| Componente | Prima | Dopo |
|------------|-------|------|
| **Models** | 4 | 5 (+Customer) |
| **Migrations** | 2 | 5 (+3 nuove) |
| **Pivot Tables** | 0 | 2 (customer_user, customer_survey) |
| **Policies** | 1 | 2 (+CustomerPolicy) |
| **Relazioni Many-to-Many** | 0 | 2 |

## ⚠️ Breaking Changes

### Survey Model
```diff
- client_id UUID NOT NULL
+ client_id UUID NULL  (ora opzionale)

- Survey appartiene a 1 solo Client
+ Survey appartiene a N Customers (many-to-many)
```

### Policy
```diff
- Verifica: $survey->client_id === $client->id
+ Verifica: User appartiene a Customer che ha il Survey
```

## 🎓 Concetti Chiave

### Separazione Client vs Customer

| Aspetto | Client OAuth | Customer |
|---------|-------------|----------|
| **Scopo** | Autenticazione API | Organizzazione business |
| **Tabella** | oauth_clients | customers |
| **Relazione User** | MorphMany (owner) | BelongsToMany (membership) |
| **Relazione Survey** | HasMany (deprecato) | BelongsToMany (attivo) |
| **Usa per** | OAuth token | Grouping, multi-tenancy |

### Authorization Chain

```
API Request
  ↓
Client OAuth (authentication)
  ↓
User (client.owner)
  ↓
Customer (user.customers)
  ↓
Survey (customer.surveys)
  ↓
Authorization: User può operare sul Survey?
```

## 🚀 Prossimi Passi

1. ✅ Studio e documentazione completata
2. ⏳ Implementazione Model Customer
3. ⏳ Migrations pivot tables
4. ⏳ Aggiornamento relazioni
5. ⏳ Aggiornamento Policy
6. ⏳ Aggiornamento Test
7. ⏳ Verifica finale

---

*Piano studiato e documentato - pronto per implementazione*  
*Vedi: `docs/customer-architecture.md` e `docs/client-vs-customer.md`*

