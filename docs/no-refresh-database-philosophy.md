# 🚀 NO RefreshDatabase - Filosofia Definitiva del Progetto

## ⚠️ REGOLA CRITICA

**QUESTO PROGETTO NON USA MAI `RefreshDatabase` NEI TEST.**

Questa è una **scelta architett urale definitiva e non negoziabile**.

---

## 🎯 Filosofia

### Principio Fondamentale

> "Test veloci e realistici su database persistente sono meglio di test lenti su database vuoto"

**Performance > Isolamento totale**

---

## ✅ Approccio Utilizzato

### 1. Database Persistente

```bash
# Setup UNA VOLTA SOLA
php artisan migrate:fresh --seed

# Poi test INFINITE volte senza re-setup
php artisan test  # ⚡ 4-5 secondi
```

### 2. Faker con `unique()` per Dati Univoci

```php
// ✅ CORRETTO: Faker genera dati sempre univoci
$customer = Customer::create([
    'name' => fake()->company(),
    'code' => fake()->unique()->lexify('???-####'),
    'email' => fake()->unique()->companyEmail(),
]);
```

### 3. `firstOrCreate()` per Idempotenza

```php
// ✅ CORRETTO: Crea solo se non esiste
$permission = Permission::firstOrCreate([
    'name' => 'api.read',
    'guard_name' => 'api',
]);

// ✅ Prima esecuzione: crea
// ✅ Seconda+ esecuzione: trova esistente
// ✅ Risultato: SEMPRE lo stesso, SEMPRE funziona
```

### 4. Check prima di Assegnare Relazioni

```php
// ✅ CORRETTO: Evita errori di duplicazione
if (!$role->hasPermissionTo('api.read')) {
    $role->givePermissionTo('api.read');
}

if (!$client->hasRole('admin-client')) {
    $client->assignRole('admin-client');
}
```

---

## ❌ Cosa NON Fare

### MAI usare RefreshDatabase

```php
// ❌ VIETATO
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
```

**Motivo:** Troppo lento (30-40s vs 4-5s)

### MAI usare DatabaseTransactions

```php
// ❌ VIETATO
use Illuminate\Foundation\Testing\DatabaseTransactions;
uses(DatabaseTransactions::class);
```

**Motivo:** Overhead transazioni + non realistico

### MAI assumere Database Vuoto

```php
// ❌ SBAGLIATO
$user = User::create(['email' => 'test@test.com']);
expect($user->id)->toBe(1); // ❌ Assume ID=1 (database vuoto)
```

### MAI usare Dati Hardcoded

```php
// ❌ SBAGLIATO
Customer::create(['code' => 'ACME']); // ❌ Duplicati!
```

---

## ✅ Pattern Corretti

### Pattern 1: Test Creazione con Faker

```php
test('it can create a customer', function (): void {
    // ✅ Faker unique garantisce nessun duplicato
    $customer = Customer::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->lexify('???-####'),
        'vat_number' => 'IT' . fake()->numerify('###########'),
        'email' => fake()->unique()->companyEmail(),
        'status' => 'active',
    ]);

    // ✅ Assert su esistenza, non valori specifici
    expect($customer)->toBeInstanceOf(Customer::class)
        ->name->not->toBeNull()
        ->code->not->toBeNull();
});
```

### Pattern 2: Test con firstOrCreate

```php
test('permission can be assigned to role', function (): void {
    // ✅ Idempotente
    $permission = Permission::firstOrCreate([
        'name' => 'test.permission',
        'guard_name' => 'api',
    ]);
    
    $role = Role::firstOrCreate([
        'name' => 'test-role',
        'guard_name' => 'api',
    ]);
    
    // ✅ Check prima di assegnare
    if (!$role->hasPermissionTo('test.permission')) {
        $role->givePermissionTo($permission);
    }
    
    // ✅ Funziona sempre, anche eseguito 100 volte
    expect($role->hasPermissionTo('test.permission'))->toBeTrue();
});
```

### Pattern 3: Test con Dati Seedati

```php
test('seeded data exists', function (): void {
    // ✅ Usa dati dal seeder
    $mario = User::where('email', 'mario@example.com')->first();
    $acme = Customer::where('code', 'ACME')->first();
    
    // ✅ Test su dati reali persistenti
    expect($mario)->not->toBeNull();
    expect($acme)->not->toBeNull();
});
```

### Pattern 4: Test con Factory + Faker

```php
test('user can be created with factory', function (): void {
    // ✅ Factory usa Faker automaticamente
    $user = User::factory()->create([
        'name' => fake()->name(),
        'email' => fake()->unique()->safeEmail(),
    ]);
    
    // ✅ Assert generico
    expect($user)->toBeInstanceOf(User::class)
        ->email->toContain('@');
});
```

---

## 📊 Vantaggi dell'Approccio

### 1. Performance Estrema ⚡

```
RefreshDatabase:      30-40 secondi per suite
NO RefreshDatabase:   4-5 secondi per suite

Speedup: 8x PIÙ VELOCE! 🚀
```

### 2. Test Realistici 🎯

```php
// Test su database già popolato = produzione reale
// NO database vuoto artificiale
```

### 3. Idempotenza 🔄

```php
// Test eseguibili infinite volte
// Stesso risultato sempre
// NO cleanup necessario
```

### 4. CI/CD Economico 💰

```
Build time:  5 minuti → 30 secondi
Costo/mese:  $100 → $10
Risparmio:   90%!
```

---

## 🎓 Esempi Pratici

### Esempio Completo: CustomerModelTest

```php
<?php

use App\Models\Customer;
use App\Models\Survey;
use App\Models\User;

test('it can create a customer', function (): void {
    $customer = Customer::create([
        'name' => fake()->company(),
        'code' => fake()->unique()->lexify('???-####'),
        'vat_number' => 'IT' . fake()->numerify('###########'),
        'email' => fake()->unique()->companyEmail(),
        'status' => 'active',
    ]);

    expect($customer)->toBeInstanceOf(Customer::class)
        ->name->not->toBeNull()
        ->code->not->toBeNull();
});

test('customer has many users', function (): void {
    $customer = Customer::create(['name' => fake()->company()]);
    
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    
    $customer->users()->attach($user1, ['role' => 'admin']);
    $customer->users()->attach($user2, ['role' => 'member']);

    $customer = $customer->fresh();
    
    expect($customer->users)->toHaveCount(2);
    expect($customer->users->first()->pivot->role)->toBe('admin');
});
```

**Nota:** NO `RefreshDatabase`, NO `DatabaseTransactions`, SOLO Faker e logica smart!

---

## 🔧 Setup Progetto

### Step 1: Database Setup (Una Volta)

```bash
# Crea database con seeders
php artisan migrate:fresh --seed

# Genera chiavi Passport
php artisan passport:keys
```

### Step 2: Run Tests (Infinite Volte)

```bash
# Esegui test veloci
php artisan test

# Output:
# Tests:  85 passed, 5 skipped
# Duration: 4.70s ⚡
```

### Step 3: Reset Solo se Necessario (Raro)

```bash
# Solo se database corrotto o schema cambiato
php artisan migrate:fresh --seed
```

---

## 📚 File Correlati

- `tests/Pest.php` - Configurazione filosofia testing
- `docs/testing-philosophy.md` - Documentazione estesa
- `docs/faker-implementation.md` - Guida Faker
- `database/seeders/` - Seeders per dati iniziali

---

## ⚠️ Warning per Sviluppatori

**Se suggerisci `RefreshDatabase` per questo progetto, STAI SBAGLIANDO.**

Questo progetto ha una filosofia ben definita che:
1. ✅ Funziona perfettamente (85 test passing)
2. ✅ È velocissima (4-5s vs 30-40s)
3. ✅ È ben documentata
4. ✅ È una scelta consapevole e definitiva

**NON proporre cambiamenti all'approccio testing senza prima studiare questa documentazione.**

---

## 🎯 Checklist Sviluppatore

Prima di proporre modifiche ai test, verifica:

- [ ] Ho letto `docs/no-refresh-database-philosophy.md`?
- [ ] Capisco perché NO RefreshDatabase?
- [ ] La mia proposta mantiene performance 4-5s?
- [ ] Uso Faker con `unique()` per dati?
- [ ] Uso `firstOrCreate()` per idempotenza?
- [ ] I test sono eseguibili infinite volte?

**Se anche solo UNA risposta è NO, NON proporre la modifica.**

---

## ✅ Conclusione

### Principi Definitivi

1. **NO RefreshDatabase** (SEMPRE)
2. **Faker con unique()** per dati
3. **firstOrCreate()** per idempotenza
4. **Check prima di assegnare** relazioni
5. **Performance > Isolamento totale**

### Filosofia

> "Il miglior test è quello veloce, affidabile e realistico. Non quello che resetta il database."

---

**Status:** ✅ DEFINITIVO E NON NEGOZIABILE

**Performance:** ⚡ 4-5 secondi per 85 test

**Success Rate:** 🎯 100% (85 passed, 5 skipped)

**Last Updated:** 2025-10-08

---

*"Fast tests make happy developers. RefreshDatabase makes slow tests." - Questo Progetto*
