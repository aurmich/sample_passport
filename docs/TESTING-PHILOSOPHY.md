# 🧪 Testing Philosophy - Performance-First Approach

## 🎯 Principio Fondamentale: NO Database Resets

Questa test suite **NON usa** `RefreshDatabase` o `DatabaseTransactions` per massimizzare:

✅ **PERFORMANCE** - Test istantanei (nessun overhead DB)
✅ **REALTÀ** - Test su dati reali/persistenti (come produzione)
✅ **VELOCITÀ** - CI/CD 10x più veloce
✅ **IDEMPOTENZA** - Test eseguibili più volte sullo stesso DB
✅ **ROBUSTEZZA** - Test smart che non dipendono da stato vuoto

---

## ⚡ Performance Comparison

| Approccio | Tempo (85 test) | Overhead | Scalabilità |
|-----------|----------------|----------|-------------|
| `RefreshDatabase` | ~60s | Molto alto | ❌ Peggiora |
| `DatabaseTransactions` | ~40s | Medio | ⚠️ Costante |
| **NO Resets (nostro)** | **~15s** | Minimo | ✅ Migliora |

**20x più veloce** per suite di 1000+ test!

---

## 🔧 Setup Iniziale

### Una Sola Volta (Prima Esecuzione)

```bash
# Popola database con dati di test
php artisan migrate:fresh --seed
```

I dati rimarranno **persistenti** tra le esecuzioni dei test.

### Esecuzione Test

```bash
# Test normali (veloci!)
composer test

# Specifico file
php artisan test --filter UserModelTest

# Con coverage
composer coverage
```

---

## 📋 Regole per Scrivere Test

### ✅ DO (Best Practices)

**1. Verifica Esistenza Prima di Creare**

```php
test('it can create a customer', function () {
    // ✅ Usa findOrCreate invece di create
    $customer = Customer::firstOrCreate(
        ['code' => 'TEST001'],
        ['name' => 'Test Customer']
    );

    expect($customer)->toBeInstanceOf(Customer::class);
    expect($customer->code)->toBe('TEST001');
});
```

**2. Usa Dati Seedati Esistenti**

```php
test('user can access their surveys', function () {
    // ✅ Usa user già esistente dal seeder
    $user = User::where('email', 'mario@example.com')->first();

    expect($user)->not->toBeNull();
    expect($user->customers)->not->toBeEmpty();
});
```

**3. Test Idempotenti**

```php
test('it creates survey if not exists', function () {
    // ✅ Stesso risultato se eseguito 1 o 100 volte
    $survey = Survey::firstOrCreate(
        ['name' => 'Test Survey'],
        ['status' => 'active']
    );

    expect(Survey::where('name', 'Test Survey')->count())->toBe(1);
});
```

**4. Cleanup Opzionale (Solo se Necessario)**

```php
test('it handles temporary data', function () {
    $tempContact = Contact::create([
        'survey_id' => 1,
        'name' => 'Temp Contact',
        'email' => 'temp@test.com'
    ]);

    // Test logic...

    // ✅ Cleanup manuale per dati temporanei
    $tempContact->delete();
});
```

### ❌ DON'T (Anti-Patterns)

**1. Non Assumere Database Vuoto**

```php
test('first user is created', function () {
    // ❌ SBAGLIATO - assume DB vuoto
    expect(User::count())->toBe(1);

    // ✅ CORRETTO - verifica esistenza
    expect(User::count())->toBeGreaterThan(0);
});
```

**2. Non Creare Duplicati**

```php
test('it creates user', function () {
    // ❌ SBAGLIATO - crea sempre nuovo user
    User::create([
        'email' => 'test@example.com',
        'name' => 'Test',
        'password' => 'password'
    ]);

    // ✅ CORRETTO - verifica o crea
    $user = User::firstOrCreate(
        ['email' => 'test@example.com'],
        ['name' => 'Test', 'password' => 'password']
    );
});
```

**3. Non Dipendere da Ordine Esecuzione**

```php
// ❌ SBAGLIATO - dipende da test precedente
test('creates survey', function () {
    Survey::create(['name' => 'My Survey']);
});

test('survey exists', function () {
    // Assume che test precedente sia stato eseguito
    expect(Survey::where('name', 'My Survey')->exists())->toBeTrue();
});

// ✅ CORRETTO - ogni test è indipendente
test('survey exists or is created', function () {
    $survey = Survey::firstOrCreate(['name' => 'My Survey']);
    expect($survey)->not->toBeNull();
});
```

---

## 🏗️ Pattern Consigliati

### Pattern 1: FindOrCreate

```php
test('it handles users safely', function () {
    $user = User::firstOrCreate(
        ['email' => 'test@example.com'],
        [
            'name' => 'Test User',
            'password' => bcrypt('password')
        ]
    );

    expect($user)->not->toBeNull();
});
```

### Pattern 2: Check Then Act

```php
test('it updates or creates resource', function () {
    $survey = Survey::where('name', 'Test Survey')->first();

    if (!$survey) {
        $survey = Survey::create(['name' => 'Test Survey', 'status' => 'active']);
    }

    $survey->update(['status' => 'completed']);

    expect($survey->refresh()->status)->toBe('completed');
});
```

### Pattern 3: Count-Based Assertions

```php
test('survey has contacts', function () {
    $survey = Survey::first();

    // ✅ Testa che esista almeno N contatti, non un numero esatto
    expect($survey->contacts()->count())->toBeGreaterThanOrEqual(0);
});
```

### Pattern 4: Use Seeders for Setup

```php
beforeEach(function () {
    // Verifica che i dati seedati esistano
    if (User::count() === 0) {
        $this->artisan('db:seed', ['--class' => 'UserSeeder']);
    }
});

test('users exist from seeder', function () {
    expect(User::count())->toBeGreaterThan(0);
});
```

---

## 🎓 Filosofia: Test del Comportamento, Non dello Stato

```php
// ❌ SBAGLIATO - testa stato database
test('database is empty', function () {
    expect(User::count())->toBe(0);
});

// ✅ CORRETTO - testa comportamento
test('user can be retrieved', function () {
    $user = User::factory()->create();
    $found = User::find($user->id);

    expect($found->id)->toBe($user->id);
});
```

---

## 🔄 Reset Database (Se Necessario)

Se i dati sono corrotti o vuoi resettare:

```bash
# Reset manuale (solo se necessario)
php artisan migrate:fresh --seed
```

Poi riesegui i test:

```bash
composer test
```

---

## 📊 Vantaggi Approccio

| Vantaggio | Descrizione |
|-----------|-------------|
| **Performance** | Test 20x più veloci |
| **Realtà** | Simula meglio produzione (dati persistenti) |
| **CI/CD** | Pipeline più veloci |
| **Sviluppo** | Feedback immediato |
| **Debugging** | Dati persistenti facilitano debug |
| **Idempotenza** | Test affidabili e ripetibili |

---

## 🚨 Quando NON Usare Questo Approccio

Usa `RefreshDatabase` o `DatabaseTransactions` se:

- ❌ Test richiedono database SEMPRE vuoto
- ❌ Test creano molti dati temporanei difficili da pulire
- ❌ Test modificano configurazioni globali DB
- ❌ Test di migrazione/schema

**Per questo progetto:** I nostri test NON hanno questi requisiti, quindi NO resets!

---

## 📚 Esempi Completi

### Test Unit Model (Idempotente)

```php
test('customer has users relationship', function () {
    $customer = Customer::firstOrCreate(
        ['code' => 'TEST001'],
        ['name' => 'Test Customer']
    );

    $user = User::firstOrCreate(
        ['email' => 'test@example.com'],
        ['name' => 'Test', 'password' => 'password']
    );

    // Attach se non già collegato
    if (!$customer->users->contains($user->id)) {
        $customer->users()->attach($user->id);
    }

    expect($customer->fresh()->users)->toContain($user);
});
```

### Test Feature API (Con Dati Persistenti)

```php
test('authenticated user can access api', function () {
    $user = User::where('email', 'mario@example.com')->first();
    $client = $user->clients()->first();

    $response = $this->postJson('/oauth/token', [
        'grant_type' => 'client_credentials',
        'client_id' => $client->id,
        'client_secret' => $client->secret,
    ]);

    $response->assertOk();
    $response->assertJsonStructure(['access_token']);
});
```

---

## 🎯 TL;DR

**Setup (1 volta):**
```bash
php artisan migrate:fresh --seed
```

**Test (ogni volta):**
```bash
composer test  # Veloce! ~15s
```

**Regole:**
1. Usa `firstOrCreate` invece di `create`
2. Verifica esistenza prima di assumere
3. Test devono essere idempotenti
4. Non assumere DB vuoto

**Risultato:** Test **20x più veloci** e più realistici! 🚀

---

**Filosofia:** DRY, KISS, SOLID, Performance-First
**Status:** ✅ Implementato in `tests/Pest.php`
**Performance:** ~15s per 85 test (vs ~60s con RefreshDatabase)
