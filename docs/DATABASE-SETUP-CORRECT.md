# ✅ Setup Database Corretto - MAI migrate:fresh

## ⚠️ REGOLA CRITICA

**QUESTO PROGETTO USA DATABASE PERSISTENTE**

**MAI usare `php artisan migrate:fresh` in local development!**

---

## ✅ Setup Corretto

### Prima Volta (SOLO Una Volta Ever)

```bash
# 1. Crea file database
touch database/database.sqlite
touch database/testing.sqlite

# 2. Esegui migrations (crea tabelle)
php artisan migrate

# 3. Popola dati iniziali
php artisan db:seed

# 4. Genera chiavi OAuth
php artisan passport:keys

# 5. Verifica
php artisan test  # Deve passare tutti i test
```

**FATTO! Database pronto per sempre.**

---

## 🔄 Workflow Quotidiano

```bash
# Ogni giorno, SOLO:
php artisan test  # ⚡ 32s

# STOP. Non serve altro!
```

**NO migrate, NO seed, NO fresh, NO reset.**

---

## 🆕 Aggiunta Nuove Features

### Nuova Migration

```bash
# 1. Crea migration
php artisan make:migration add_column_to_table

# 2. Edita migration file
# database/migrations/xxxx_add_column_to_table.php

# 3. Esegui SOLO la nuova migration
php artisan migrate  # NO fresh!

# ✅ Dati esistenti preservati
```

### Nuovi Dati

```bash
# 1. Crea seeder
php artisan make:seeder NewDataSeeder

# 2. Edita seeder con firstOrCreate()
class NewDataSeeder extends Seeder {
    public function run() {
        Model::firstOrCreate(['key' => 'value'], [...]);
    }
}

# 3. Esegui SOLO il nuovo seeder
php artisan db:seed --class=NewDataSeeder

# ✅ Dati esistenti preservati
```

---

## ⚠️ Quando Potrebbe Servire Reset (RARISSIMO)

### Scenario UNICO: Database Veramente Corrotto

```bash
# ⚠️ ULTIMA RISORSA (probabilità: 0.001%)

# 1. Backup SEMPRE
cp database/database.sqlite database/database.sqlite.backup

# 2. Reset manuale (NO migrate:fresh!)
rm database/database.sqlite
touch database/database.sqlite

# 3. Ricrea
php artisan migrate
php artisan db:seed
php artisan passport:keys

# 4. Verifica
php artisan test
```

**Questo dovrebbe accadere MAI o quasi mai!**

---

## 🎯 Pattern Seeders Corretti

### ✅ CORRETTO: firstOrCreate

```php
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ Idempotente: eseguibile N volte
        User::firstOrCreate(
            ['email' => 'mario@example.com'],  // Chiave univoca
            [
                'name' => 'Mario Rossi',
                'password' => bcrypt('password'),
            ]
        );
        
        // Prima run: crea
        // Seconda+ run: trova esistente, NO errori
    }
}
```

### ❌ SBAGLIATO: create Diretto

```php
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ❌ NON idempotente
        User::create([
            'email' => 'mario@example.com',
            'name' => 'Mario Rossi',
            'password' => bcrypt('password'),
        ]);
        
        // Prima run: OK
        // Seconda run: ❌ UNIQUE constraint violation!
    }
}
```

---

## 📊 Vantaggi Database Persistente

### 1. Performance

```
Con migrate:fresh:     Setup 30s + Test 120s = 150s per ciclo
Con persistente:       Test 32s = 32s per ciclo

RISPARMIO: 118s (-79%)!
```

### 2. Dati Realistici

```php
// Database popolato = produzione
$mario = User::where('email', 'mario@example.com')->first();
// ✅ Dati reali, test realistici

// Database vuoto = artificiale
$mario = User::factory()->create();
// ⚠️ Sempre dati nuovi, scenario irreale
```

### 3. Accumulo Dati Utili

```
Dopo 100 run test:
- 1000+ records creati
- Edge cases naturali
- Dati per profiling
- Scenario reali testati

Con migrate:fresh:
- Sempre database vuoto
- NO history
- NO edge cases accumulati
```

---

## 🔧 Alternative a migrate:fresh

### Voglio "Pulire" Test Data

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh

# ✅ CORRETTO: Query selettiva
php artisan tinker
>>> Contact::whereDate('created_at', today())->delete()
>>> # Pulisce solo dati di oggi, preserva seedati
```

### Voglio "Ricominciare"

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh

# ✅ CORRETTO
# Non serve! Database è già pronto
php artisan test
```

### Ho "Rotto Qualcosa"

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh  # Soluzione brutale

# ✅ CORRETTO
php artisan tinker
>>> DB::table('broken_table')->truncate()  # Fix chirurgico
>>> # O delete selettivo
```

---

## 📚 Documentazione Correlata

### Must-Read

1. [`DATABASE-PERSISTENT-PHILOSOPHY.md`](./DATABASE-PERSISTENT-PHILOSOPHY.md) - Filosofia completa
2. [`MAI-MIGRATE-FRESH.md`](./MAI-MIGRATE-FRESH.md) - Regola critica
3. [`testing-philosophy.md`](./testing-philosophy.md) - Testing approach
4. [`seeders-guide.md`](./seeders-guide.md) - Seeders idempotenti

---

## ✅ Checklist Sviluppatore

**Prima di qualsiasi comando database:**

- [ ] Sto per usare `migrate:fresh`?
  - ❌ SÌ → FERMATI, leggi questa doc
  - ✅ NO → Procedi

- [ ] Il comando distrugge dati?
  - ❌ SÌ → Trova alternativa
  - ✅ NO → OK

- [ ] Database è persistente?
  - ✅ SÌ → NO comandi distruttivi
  - ❌ NO (CI) → OK fresh

- [ ] Ho letto DATABASE-PERSISTENT-PHILOSOPHY.md?
  - ❌ NO → Leggi prima!
  - ✅ SÌ → Procedi con cautela

---

## 🎯 Conclusione

### Regola Definitiva

**Database persistente = Asset prezioso**

**Preserva, non distruggere.**

### Comandi Permessi

```bash
✅ php artisan migrate           (nuove migrations)
✅ php artisan db:seed --class=X (seeder specifico)
✅ php artisan test              (sempre)
✅ php artisan tinker            (query manuali)
```

### Comandi VIETATI

```bash
❌ php artisan migrate:fresh
❌ php artisan migrate:reset
❌ php artisan db:wipe
```

### Filosofia

> "Un database ben mantenuto non ha bisogno di reset."

---

**Status:** ✅ REGOLA CRITICA

**Enforcement:** 🚨 ZERO TOLERANCE

**Exception:** SOLO CI/CD con database temporaneo

**Last Updated:** 2025-10-08

---

*"migrate:fresh is the enemy. migrate is the friend." - Questo Progetto*
