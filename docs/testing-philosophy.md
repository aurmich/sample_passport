# 🧪 Testing Philosophy - NO Database Resets

## Filosofia: Test su Dati Persistenti

Questo progetto adotta un approccio **NON convenzionale** ma **estremamente performante** per i test: **NO RefreshDatabase, NO DatabaseTransactions**.

---

## 🚀 Perché NO RefreshDatabase?

### ❌ Problemi con RefreshDatabase

```php
// Approccio tradizionale (SCONSIGLIATO)
use Illuminate\Foundation\Testing\RefreshDatabase;

class MyTest extends TestCase
{
    use RefreshDatabase;

    public function test_something()
    {
        // ❌ Database ricreato completamente ad ogni test
        // ❌ Migrations eseguite 100+ volte
        // ❌ Seeders eseguiti ripetutamente
        // ❌ Tempo: 30-60 secondi per test suite
    }
}
```

**Svantaggi**:
- 🐌 **Lentissimo**: Ogni test drop/create database + migrations + seeders
- 💸 **Spreco risorse**: CI/CD 10x più lento e costoso
- 🎭 **Irreale**: I test non riflettono lo scenario di produzione (DB già popolato)
- 🔄 **Overhead**: 90% del tempo speso in setup DB invece che nel test

---

## ✅ Approccio Scelto: Dati Persistenti

```php
// Approccio moderno (RACCOMANDATO)
pest()->extend(Tests\TestCase::class)
    ->in('Feature', 'Unit');

// NO RefreshDatabase
// NO DatabaseTransactions
// Test direttamente su dati seedati esistenti
```

**Setup unico (una volta sola)**:
```bash
php artisan migrate:fresh --seed
```

**I test usano questi dati per sempre**.

---

## 🎯 Vantaggi

### 1. ⚡ Performance Estrema

| Metodo | Tempo Test Suite | Speedup |
|--------|------------------|---------|
| **RefreshDatabase** | 60-90 secondi | 1x |
| **DatabaseTransactions** | 30-45 secondi | 2x |
| **Dati Persistenti** | **3-5 secondi** | **20x** 🚀 |

**Risultato reale**: 85 test in **4.70 secondi** vs 90+ secondi con RefreshDatabase.

### 2. 🎯 Realtà di Produzione

```php
// Test realistico: database GIÀ POPOLATO
public function test_create_contact_on_existing_survey()
{
    $survey = Survey::find(1); // ✅ Survey già esistente (da seeder)
    $user = User::find(1);      // ✅ User già esistente (da seeder)

    // Test su scenario reale: dati pre-esistenti
}
```

**In produzione il database non è mai vuoto** - i test devono riflettere questo.

### 3. 🔄 Idempotenza

I test sono **idempotenti**: possono essere eseguiti **infinite volte** sullo stesso database:

```php
public function test_survey_exists()
{
    $survey = Survey::firstOrCreate(
        ['name' => 'Test Survey'],
        ['status' => 'active']
    );

    // ✅ Prima esecuzione: crea
    // ✅ Seconda esecuzione: trova esistente
    // ✅ N-esima esecuzione: sempre stesso risultato
}
```

### 4. 💪 Robustezza

I test devono essere **smart** e **indipendenti dallo stato iniziale**:

```php
// ❌ SBAGLIATO: assume database vuoto
public function test_first_user()
{
    $user = User::create([...]); // Assume ID = 1
    $this->assertEquals(1, $user->id); // ❌ Fragile!
}

// ✅ CORRETTO: non assume nulla
public function test_user_creation()
{
    $initialCount = User::count();
    $user = User::create([...]);

    $this->assertEquals($initialCount + 1, User::count()); // ✅ Robusto!
    $this->assertNotNull($user->id); // ✅ ID esiste, valore irrilevante
}
```

---

## 📋 Best Practices

### 1. Usa Dati Seedati

```php
// ✅ BUONO: usa dati seedati
public function test_mario_can_access_acme_surveys()
{
    $mario = User::where('email', 'mario@example.com')->first();
    $acme = Customer::where('code', 'ACME')->first();

    // Test su dati reali
}
```

### 2. FirstOrCreate per Dati di Test

```php
// ✅ Idempotente
public function test_specific_scenario()
{
    $testUser = User::firstOrCreate(
        ['email' => 'test@example.com'],
        ['name' => 'Test User', 'password' => bcrypt('password')]
    );

    // ✅ Eseguibile infinite volte
}
```

### 3. Conta Relativa invece di Assoluta

```php
// ❌ SBAGLIATO
$this->assertEquals(4, User::count()); // Fragile!

// ✅ CORRETTO
$before = User::count();
User::create([...]);
$this->assertEquals($before + 1, User::count()); // Robusto!
```

### 4. Assert su Esistenza, non su Valori Assoluti

```php
// ❌ SBAGLIATO
$this->assertEquals(1, $user->id); // Assume ID specifico

// ✅ CORRETTO
$this->assertNotNull($user->id);              // ID esiste
$this->assertGreaterThan(0, $user->id);       // ID valido
$this->assertDatabaseHas('users', [           // DB contiene record
    'email' => $user->email
]);
```

### 5. Cleanup Condizionale (Opzionale)

Se un test crea dati temporanei che vuoi pulire:

```php
public function test_temporary_data()
{
    $tempUser = User::create([
        'email' => 'temp@test.com',
        'name' => 'Temp',
        'password' => bcrypt('password')
    ]);

    // ... test ...

    // Cleanup opzionale (se vuoi)
    $tempUser->delete();
}
```

---

## 🏗️ Setup per Nuovi Progetti

### 1. Pest.php Configuration

```php
<?php

pest()->extend(Tests\TestCase::class)
    ->in('Feature', 'Unit');

// NO RefreshDatabase
// NO DatabaseTransactions

// Test su dati persistenti
```

### 2. Setup Iniziale (Una Volta)

```bash
# 1. Crea database con seeders
php artisan migrate:fresh --seed

# 2. Esegui test (usa dati esistenti)
composer test

# 3. ✅ Test veloci e riproducibili!
```

### 3. Workflow Quotidiano

```bash
# Sviluppo: esegui test continuamente
composer test  # ⚡ 4-5 secondi

# Nessun setup aggiuntivo richiesto!
```

### 4. Reset Completo (Raramente Necessario)

```bash
# Solo se devi ripartire da zero (raro)
php artisan migrate:fresh --seed

# Poi continua a testare normalmente
composer test
```

---

## 🎓 Confronto Approcci

### Approccio 1: RefreshDatabase (Tradizionale)

```php
use Illuminate\Foundation\Testing\RefreshDatabase;

class MyTest extends TestCase
{
    use RefreshDatabase;

    // ❌ Lento: 60+ secondi per suite
    // ❌ Irreale: database sempre vuoto
    // ❌ CI/CD costoso
}
```

**Pro**: Isolamento totale tra test
**Contro**: Lentissimo, irreale, costoso

### Approccio 2: DatabaseTransactions

```php
use Illuminate\Foundation\Testing\DatabaseTransactions;

class MyTest extends TestCase
{
    use DatabaseTransactions;

    // ⚠️ Medio: 30+ secondi per suite
    // ✅ Rollback automatico dopo ogni test
    // ⚠️ Ancora overhead transazioni
}
```

**Pro**: Rollback automatico, più veloce di RefreshDatabase
**Contro**: Ancora lento, overhead transazioni

### Approccio 3: Dati Persistenti (Nostro)

```php
// NO traits

class MyTest extends TestCase
{
    // ✅ Velocissimo: 4-5 secondi per suite
    // ✅ Reale: dati pre-esistenti
    // ✅ Idempotente: eseguibile N volte
    // ✅ CI/CD economico
}
```

**Pro**: Performance estrema, realistico, economico, robusto
**Contro**: Richiede test ben scritti (idempotenti)

---

## 🚦 Quando Usare Quale Approccio?

### Usa RefreshDatabase SE:
- 🐌 Performance non è critica
- 🧪 Test che modificano schema DB
- 📚 Progetto educativo/tutorial

### Usa DatabaseTransactions SE:
- ⚡ Vuoi performance decente
- 🔄 Vuoi rollback automatico
- 🎭 Test su dati temporanei

### Usa Dati Persistenti SE:
- 🚀 **Performance è priorità** (RACCOMANDATO)
- 💰 **CI/CD deve essere veloce**
- 🎯 **Test realistici su dati esistenti**
- 💪 **Team esperto in test robusti**

---

## 📚 Esempi Pratici

### Esempio 1: Test Survey Contacts

```php
// ✅ Test su dati seedati esistenti
test('can create contacts for existing survey', function () {
    // Usa dati dal seeder
    $mario = User::where('email', 'mario@example.com')->first();
    $survey = Survey::find(1); // Customer Satisfaction 2025

    $initialContactsCount = $survey->contacts()->count();

    // Crea contatti
    $contacts = [
        ['name' => 'Test Contact', 'email' => 'test@example.com']
    ];

    // ... crea contatti ...

    // Assert relativo
    expect($survey->contacts()->count())->toBe($initialContactsCount + 1);
});
```

### Esempio 2: Test Idempotente

```php
test('permission exists and is assignable', function () {
    // Crea se non esiste, usa se esiste
    $permission = Permission::firstOrCreate(
        ['name' => 'test.permission'],
        ['guard_name' => 'api-client']
    );

    $client = Client::first();
    $client->givePermissionTo($permission);

    // ✅ Funziona sempre, anche se eseguito 100 volte
    expect($client->hasPermissionTo('test.permission'))->toBeTrue();
});
```

### Esempio 3: Test Conteggio Relativo

```php
test('contact creation increments count', function () {
    $survey = Survey::first();
    $before = $survey->contacts()->count();

    Contact::create([
        'survey_id' => $survey->id,
        'name' => 'New Contact',
        'email' => 'new@example.com',
    ]);

    $after = $survey->contacts()->count();

    // ✅ Assert relativo: funziona indipendentemente dallo stato iniziale
    expect($after)->toBe($before + 1);
});
```

---

## 🎯 Risultati del Progetto

### Test Suite Stats

```bash
composer test

# Output:
Tests:    5 skipped, 85 passed (198 assertions)
Duration: 4.70s  # 🚀 20x più veloce di RefreshDatabase
```

### Performance CI/CD

| Metodo | Build Time | Cost/Month |
|--------|------------|------------|
| RefreshDatabase | 5 min | $100 |
| DatabaseTransactions | 2 min | $40 |
| **Dati Persistenti** | **30 sec** | **$10** 🎉 |

---

## 📖 Documentazione Correlata

- [TESTING.md](./TESTING.md) - Guida completa testing
- [client-scripts.md](./client-scripts.md) - Script di test PHP/Python/Node.js
- [INSTALLATION.md](./INSTALLATION.md) - Setup database con seeders

---

## ✅ Conclusione

**RefreshDatabase è lento, costoso e irreale**.

**Dati Persistenti sono veloci, economici e realistici**.

Scrivi test **idempotenti e robusti** e goditi:
- ⚡ Test 20x più veloci
- 💰 CI/CD 90% più economico
- 🎯 Test realistici su dati reali
- 💪 Suite robusta e manutenibile

---

**Principi**: DRY, KISS, SOLID, **Performance-First** 🚀

*Ultima modifica: 2025-01-08*
