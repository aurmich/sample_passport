# 🗄️ Database Persistente - Filosofia Definitiva

## ⚠️ REGOLA CRITICA

**MAI ASSOLUTAMENTE USARE `php artisan migrate:fresh`!**

Il database è **persistente** e **DEVE rimanere popolato**.

---

## 🎯 Filosofia Database Persistente

### Principio Fondamentale

> "Il database è un asset prezioso, non un sacrificio da ricreare"

**Il database contiene:**
- Dati seedati (Users, Customers, Surveys, OAuth Clients)
- Permissions e Roles configurati
- Relazioni many-to-many stabilite
- Dati creati dai test precedenti

**NON distruggerlo MAI.**

---

## ❌ Comandi VIETATI

### MAI Usare

```bash
# ❌ VIETATO: Distrugge tutto
php artisan migrate:fresh

# ❌ VIETATO: Ricrea da zero
php artisan migrate:fresh --seed

# ❌ VIETATO: Reset completo
php artisan migrate:reset

# ❌ VIETATO: Drop database
php artisan db:wipe

# ❌ VIETATO: Rollback tutto
php artisan migrate:rollback --step=100
```

**Questi comandi distruggono dati preziosi!**

---

## ✅ Comandi PERMESSI

### Setup Iniziale (SOLO Prima Volta)

```bash
# SOLO la primissima volta che cloni il progetto
php artisan migrate
php artisan db:seed
php artisan passport:keys
```

**Dopo questo, MAI più reset!**

### Aggiungi Nuove Migrations

```bash
# Nuova migration (senza distruggere dati)
php artisan make:migration add_column_to_users

# Esegui SOLO le nuove migrations
php artisan migrate

# ✅ Dati esistenti preservati!
```

### Aggiungi Nuovi Seeds

```bash
# Esegui SOLO un seeder specifico
php artisan db:seed --class=NewDataSeeder

# ✅ Dati esistenti NON toccati!
```

### Verifica Database

```bash
# Check stato migrations
php artisan migrate:status

# Query database
php artisan tinker
>>> User::count()
>>> Customer::all()
>>> Survey::where('status', 'active')->get()

# Verifica connessione
php artisan db:show
```

---

## 🛠️ Gestione Database Corretta

### Scenario 1: Nuova Colonna

```bash
# 1. Crea migration
php artisan make:migration add_phone_to_customers

# 2. Edita migration
# database/migrations/xxx_add_phone_to_customers.php
public function up() {
    Schema::table('customers', function (Blueprint $table) {
        $table->string('phone')->nullable();
    });
}

# 3. Esegui migration (SENZA distruggere dati)
php artisan migrate

# ✅ Colonna aggiunta, dati esistenti preservati!
```

### Scenario 2: Nuova Tabella

```bash
# 1. Crea model + migration
php artisan make:model Invoice -m

# 2. Edita migration
# database/migrations/xxx_create_invoices_table.php

# 3. Esegui migration
php artisan migrate

# ✅ Nuova tabella creata, altre tabelle intatte!
```

### Scenario 3: Aggiungere Dati

```bash
# 1. Crea seeder
php artisan make:seeder InvoiceSeeder

# 2. Edita seeder
# database/seeders/InvoiceSeeder.php

# 3. Esegui SOLO quel seeder
php artisan db:seed --class=InvoiceSeeder

# ✅ Dati aggiunti, esistenti preservati!
```

### Scenario 4: Modificare Seeder Esistente

```bash
# 1. Edita seeder
# database/seeders/UserSeeder.php

# 2. OPZIONALE: Esegui se vuoi aggiungere dati
php artisan db:seed --class=UserSeeder

# NOTA: Usa firstOrCreate() per evitare duplicati!
User::firstOrCreate(
    ['email' => 'new@example.com'],
    ['name' => 'New User', 'password' => bcrypt('password')]
);
```

---

## 🔍 Pattern firstOrCreate per Seeders

### Seeders Idempotenti

```php
// ✅ CORRETTO: Seeder eseguibile N volte
class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'mario@example.com'],
            [
                'name' => 'Mario Rossi',
                'password' => bcrypt('password'),
            ]
        );
        
        User::firstOrCreate(
            ['email' => 'luigi@example.com'],
            [
                'name' => 'Luigi Verdi',
                'password' => bcrypt('password'),
            ]
        );
    }
}

// Prima esecuzione: crea 2 users
// Seconda esecuzione: trova esistenti, NO errori
// N-esima esecuzione: sempre sicuro!
```

**Con questo pattern:**
- ✅ Seeder eseguibile infinite volte
- ✅ NO duplicati
- ✅ NO errori UNIQUE constraint
- ✅ Dati sempre consistenti

---

## ⚠️ Quando Serve "Reset" (Rarissimo)

### Scenario: Database Corrotto

**Se il database è veramente corrotto:**

```bash
# 1. Backup prima di tutto!
cp database/database.sqlite database/database.sqlite.backup

# 2. Se DAVVERO necessario (ultima risorsa):
#    a. Elimina database
rm database/database.sqlite

#    b. Ricrea (SOLO migrations, NO fresh)
touch database/database.sqlite
php artisan migrate
php artisan db:seed
php artisan passport:keys

# 3. Verifica
php artisan test
```

**MA questo dovrebbe accadere MAI o quasi mai!**

### Alternative al Reset

**PRIMA di pensare a reset, prova:**

1. **Query manual fix:**
```bash
php artisan tinker
>>> DB::table('problematic_table')->where('id', 123)->delete()
>>> Customer::where('code', 'DUPLICATE')->delete()
```

2. **Rollback specifica migration:**
```bash
# Rollback SOLO l'ultima migration
php artisan migrate:rollback --step=1

# Riapplica
php artisan migrate
```

3. **Reimporta dati specifici:**
```bash
# Esegui SOLO un seeder
php artisan db:seed --class=SpecificSeeder
```

**Reset completo è l'ULTIMA risorsa!**

---

## 📊 Vantaggi Database Persistente

### 1. ⚡ Performance Test

```bash
Con migrate:fresh ogni volta:  120+ secondi
Con database persistente:      32 secondi

RISPARMIO: -88s (-73%)!
```

### 2. 📈 Dati Realistici

```php
// Test su database popolato = produzione reale
$mario = User::where('email', 'mario@example.com')->first();

// ✅ Dati reali, test realistici
// ❌ Database vuoto = scenario artificiale
```

### 3. 🔄 Workflow Veloce

```bash
# Sviluppo quotidiano
php artisan test    # ⚡ 32s
php artisan test    # ⚡ 32s (sempre veloce!)

# Con migrate:fresh
php artisan migrate:fresh --seed  # 30s setup
php artisan test                   # 120s
php artisan migrate:fresh --seed  # 30s setup
php artisan test                   # 120s
# Totale: 300s vs 64s!
```

### 4. 💾 Dati Accumulati Utili

```php
// Dopo 100 test run, hai:
// - 1000+ records di test reali
// - Scenario edge cases naturali
// - Dati per debugging
// - Performance test reali

// ✅ Database ricco è UTILE, non un problema!
```

---

## 🎯 Setup Corretto del Progetto

### Prima Volta (Setup Iniziale)

```bash
# 1. Clone repository
git clone <repo>
cd passporttest

# 2. Install dependencies
composer install
npm install

# 3. Setup environment
cp .env.example .env
php artisan key:generate

# 4. Setup database (SOLO se NON esiste)
touch database/database.sqlite

# 5. Run migrations (SOLO se tabelle non esistono)
php artisan migrate

# 6. Seed data (SOLO se database vuoto)
php artisan db:seed

# 7. Passport keys (SOLO se non esistono)
php artisan passport:keys

# 8. Verify
php artisan test
```

**Dopo questo, il database è PRONTO per sempre!**

### Sviluppo Quotidiano

```bash
# Ogni giorno, SOLO:
php artisan test    # ⚡ 32s

# NESSUN altro comando database necessario!
```

### Aggiunta Nuove Features

```bash
# 1. Nuova migration
php artisan make:migration add_feature

# 2. Esegui SOLO la nuova
php artisan migrate  # NO fresh!

# 3. Test
php artisan test

# ✅ Dati esistenti preservati!
```

---

## 📚 Seeders Corretti

### Pattern: firstOrCreate Ovunque

```php
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ✅ CORRETTO: Idempotente
        User::firstOrCreate(
            ['email' => 'mario@example.com'],
            [
                'name' => 'Mario Rossi',
                'password' => bcrypt('password'),
            ]
        );
        
        // ✅ Eseguibile infinite volte
        // ✅ NO duplicati
        // ✅ NO errori
    }
}
```

### Anti-Pattern: create() Diretto

```php
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // ❌ SBAGLIATO: Non idempotente
        User::create([
            'email' => 'mario@example.com',
            'name' => 'Mario Rossi',
            'password' => bcrypt('password'),
        ]);
        
        // ❌ Seconda esecuzione: ERRORE UNIQUE!
    }
}
```

---

## 🎓 Best Practices

### 1. Seeders Idempotenti

```php
// SEMPRE firstOrCreate
Model::firstOrCreate($unique, $attributes);

// MAI create diretto
Model::create($attributes); // ❌
```

### 2. Migrations Additive

```php
// ✅ BUONO: Aggiungi colonne
Schema::table('users', function (Blueprint $table) {
    $table->string('phone')->nullable();
});

// ❌ EVITA: Drop colonne (perdi dati!)
Schema::table('users', function (Blueprint $table) {
    $table->dropColumn('phone'); // Dati persi!
});
```

### 3. Query Manual Fix

```php
// Se dati corrotti, fix manualmente
php artisan tinker
>>> DB::table('users')->where('email', 'corrupted')->delete()
>>> User::factory()->create(['email' => 'correct@example.com'])

// ✅ Fix chirurgico, dati intatti
// ❌ NO reset completo database
```

### 4. Backup Opzionali

```bash
# Backup prima di modifiche rischiose
cp database/database.sqlite database/database.sqlite.backup

# Se qualcosa va storto
mv database/database.sqlite.backup database/database.sqlite

# ✅ Rollback sicuro
```

---

## 📊 Workflow Development

### Ciclo Normale

```
1. Lavora sul codice
2. Run test (php artisan test)
3. Fix errori
4. Repeat

Database: SEMPRE lo stesso, SEMPRE pronto
```

### Nuova Feature

```
1. Create migration (php artisan make:migration)
2. Run migration (php artisan migrate) ← NO fresh!
3. Create seeder (se serve)
4. Run seeder (se serve)
5. Test

Database: Dati esistenti + nuovi dati
```

### Fix Bug

```
1. Identifica problema
2. Fix nel codice
3. Run test
4. Commit

Database: Invariato
```

---

## ⚠️ Errori Comuni da Evitare

### Errore 1: Reset "Per Sicurezza"

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh  # "Per essere sicuro che sia pulito"

# Problema: Distruggi dati utili!
```

### Errore 2: Reset "Perché CI/CD Lo Fa"

```bash
# ❌ SBAGLIATO: "Ma la CI fa fresh..."
php artisan migrate:fresh

# Problema: CI usa database temporaneo, tu NO!
```

### Errore 3: Reset "Test Falliscono"

```bash
# ❌ SBAGLIATO: "Test falliscono, resetto"
php artisan migrate:fresh

# ✅ CORRETTO: "Test falliscono, debuggo"
php artisan test --filter FailingTest
# Fix il problema, NON il database!
```

### Errore 4: Documentare Fresh nei Docs

```markdown
❌ SBAGLIATO in docs:
## Setup
php artisan migrate:fresh --seed

✅ CORRETTO:
## Setup (Prima Volta)
php artisan migrate
php artisan db:seed
```

---

## 🔧 Troubleshooting Senza Reset

### Problem: "Ho dati corrotti"

**Soluzione:**
```bash
php artisan tinker
>>> DB::table('table')->where('corrupted', true)->delete()
```

### Problem: "Voglio dati puliti per test"

**Soluzione:**
```php
// Usa DatabaseTransactions nei test Feature
use Illuminate\Foundation\Testing\DatabaseTransactions;
uses(DatabaseTransactions::class);

// Rollback automatico dopo ogni test!
```

### Problem: "Ho cambiato schema"

**Soluzione:**
```bash
# Crea migration che modifica schema
php artisan make:migration modify_users_table

# Esegui SOLO quella
php artisan migrate  # NO fresh!
```

### Problem: "Test creano troppi dati"

**Soluzione:**
```php
// Usa DatabaseTransactions
uses(DatabaseTransactions::class);

// Oppure cleanup manuale in afterEach()
afterEach(function () {
    Model::where('created_at', '>', now()->subMinutes(5))->delete();
});
```

---

## 📚 CI/CD vs Local

### CI/CD (Ambiente Temporaneo)

```yaml
# .github/workflows/ci.yml
# CI PUÒ usare fresh (database temporaneo)

- name: Setup Database
  run: php artisan migrate:fresh --seed
  
- name: Run Tests
  run: php artisan test
```

**CI usa database temporaneo che viene distrutto dopo ogni run.**

### Local Development (Ambiente Persistente)

```bash
# Local NON USA fresh (database persistente)

# Setup iniziale (SOLO una volta)
php artisan migrate
php artisan db:seed

# Sviluppo (sempre)
php artisan test

# NO fresh MAI!
```

**Local usa database persistente che DEVE rimanere popolato.**

---

## 🎯 Decision Tree

```
Ho bisogno di setup database?
    │
    ├─ È la PRIMA VOLTA in assoluto?
    │   └─ SÌ → php artisan migrate + db:seed
    │   └─ NO → VAI AVANTI
    │
    ├─ Ho una NUOVA migration?
    │   └─ SÌ → php artisan migrate (NO fresh!)
    │   └─ NO → VAI AVANTI
    │
    ├─ Voglio NUOVI dati seed?
    │   └─ SÌ → php artisan db:seed --class=NewSeeder
    │   └─ NO → VAI AVANTI
    │
    ├─ Database CORROTTO (grave)?
    │   └─ SÌ → Backup + manual fix (ULTIMA risorsa)
    │   └─ NO → VAI AVANTI
    │
    └─ Altrimenti?
        └─ NESSUN comando database necessario!
        └─ SOLO: php artisan test
```

---

## ✅ Checklist Pre-Comando

**Prima di eseguire QUALSIASI comando database, chiedi:**

- [ ] È davvero necessario?
- [ ] Distrugge dati esistenti?
- [ ] C'è un'alternativa meno distruttiva?
- [ ] Ho fatto backup?
- [ ] Posso fare fix manuale invece?

**Se anche solo UN dubbio → NON eseguire!**

---

## 📊 Risultati Approccio

### Con Database Persistente

```
Test run:      32s
Setup time:    0s (già pronto)
Total time:    32s

Run/giorno:    50
Tempo/giorno:  26 minuti
```

### Con migrate:fresh (ipotetico)

```
Test run:      120s
Setup time:    30s
Total time:    150s per run

Run/giorno:    50
Tempo/giorno:  125 minuti
```

**RISPARMIO: 99 minuti/giorno = 8.25 ore/settimana!** ⚡

---

## 🎯 Conclusione

### Principi Definitivi

1. **Database è asset**, non sacrificio
2. **Preserve, non destroy**
3. **Additive, non destructive**
4. **firstOrCreate, non create**
5. **migrate, mai fresh**

### Filosofia

> "Un database ben mantenuto è come un buon vino: migliora col tempo"

**Ogni test run aggiunge valore:**
- Più dati per test realistici
- Più edge cases coperti
- Più robustezza

**Reset distrugge questo valore!**

---

## ⚠️ Warning per Team

### Per Sviluppatori

**Se vedi `migrate:fresh` in un PR:**

1. ❌ **RIFIUTA** immediatamente
2. 📚 **SEGNALA** questa documentazione
3. 🎓 **EDUCA** lo sviluppatore
4. ✅ **RICHIEDI** approccio corretto

**Zero tolleranza per migrate:fresh in local development.**

### Per Documentazione

**Se scrivi docs, EVITA:**
- ❌ `php artisan migrate:fresh`
- ❌ "Resetta il database"
- ❌ "Ricrea da zero"

**USA invece:**
- ✅ `php artisan migrate` (prima volta)
- ✅ "Setup iniziale" (solo una volta)
- ✅ "Database persistente"

---

## ✅ Summary

### Comandi Permessi

```bash
✅ php artisan migrate              (nuove migrations)
✅ php artisan db:seed --class=X    (seeder specifico)
✅ php artisan passport:keys        (se mancano keys)
✅ php artisan test                 (sempre)
✅ php artisan tinker               (query manuali)
```

### Comandi VIETATI

```bash
❌ php artisan migrate:fresh        (DISTRUTTIVO)
❌ php artisan migrate:fresh --seed (DISTRUTTIVO)
❌ php artisan migrate:reset        (DISTRUTTIVO)
❌ php artisan db:wipe              (DISTRUTTIVO)
```

### Filosofia

> "Preserve, don't destroy. Add, don't replace. Grow, don't reset."

---

**Status:** ✅ REGOLA DEFINITIVA

**Philosophy:** 🗄️ **Persistent Database Always**

**Command:** ❌ **MAI migrate:fresh**

**Alternative:** ✅ **migrate + db:seed --class (solo prima volta)**

**Last Updated:** 2025-10-08

---

*"A persistent database is a happy database. A reset database is a tragedy." - Questo Progetto*
