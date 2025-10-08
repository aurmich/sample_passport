# ⚠️ MAI USARE migrate:fresh - REGOLA CRITICA

## 🚨 REGOLA #1 DEL PROGETTO

**MAI ASSOLUTAMENTE usare `php artisan migrate:fresh` in questo progetto!**

---

## ❌ Comando VIETATO

```bash
# ❌ VIETATO ASSOLUTAMENTE
php artisan migrate:fresh

# ❌ VIETATO in tutte le sue forme
php artisan migrate:fresh --seed
php artisan migrate:fresh --force
php artisan migrate:refresh
php artisan migrate:reset
php artisan db:wipe
```

---

## ✅ Comandi CORRETTI

### Setup Iniziale (SOLO Prima Volta Ever)

```bash
# SOLO la primissima volta che setup il progetto
php artisan migrate      # Crea tabelle
php artisan db:seed      # Popola dati
php artisan passport:keys  # Genera chiavi OAuth
```

### Sviluppo Quotidiano

```bash
# SOLO questo comando serve
php artisan test  # ⚡ 32s
```

### Nuova Migration

```bash
# Esegui SOLO le nuove migrations
php artisan migrate  # NO fresh!
```

### Nuovo Seeder

```bash
# Esegui SOLO il seeder specifico
php artisan db:seed --class=NewSeeder
```

---

## 🎯 Perché MAI migrate:fresh?

### Motivo 1: Distrugge Dati Preziosi

```bash
php artisan migrate:fresh
# ❌ Cancella TUTTO:
# - Users seedati (Mario, Luigi, Anna, Paolo)
# - Customers (ACME, Tech Corp, Startup)
# - Surveys configurati
# - OAuth Clients con credenziali
# - Permissions e Roles
# - Tutti i dati accumulati dai test

# Risultato: Devi rifare setup completo!
```

### Motivo 2: Rallenta Sviluppo

```bash
# Con migrate:fresh
php artisan migrate:fresh --seed  # 30s
php artisan test                   # 120s
# Totale: 150s per ogni ciclo!

# Senza migrate:fresh
php artisan test                   # 32s
# Totale: 32s per ogni ciclo!

# RISPARMIO: 118s (-79%)!
```

### Motivo 3: Database Persistente È Meglio

```php
// Con database persistente:
// - Dati reali accumulati
// - Edge cases naturali
// - Scenario realistici
// - Debugging più facile

// Con database resettato:
// - Sempre vuoto (artificiale)
// - NO history
// - NO edge cases
// - Debugging difficile
```

---

## 🔧 Fix per Docs Esistenti

### Pattern da Sostituire

```bash
# ❌ TROVA questo nei docs:
php artisan migrate:fresh --seed

# ✅ SOSTITUISCI con:
# Setup iniziale (SOLO prima volta)
php artisan migrate
php artisan db:seed
```

### Files da Correggere

**21 file contengono migrate:fresh:**
- INSTALLATION.md
- quick-start.md
- seeders-guide.md
- testing-philosophy.md
- DATABASE-TRANSACTIONS-HYBRID.md
- PROJECT-STATUS.md
- ... (altri 15)

**TODO:** Sistemare tutti i file (vedi `grep -r "migrate:fresh" docs/`)

---

## ⚠️ Eccezioni (SOLO CI/CD)

### CI/CD PUÒ Usare migrate:fresh

```yaml
# .github/workflows/ci.yml
# ✅ OK in CI (database temporaneo)
- run: php artisan migrate:fresh --seed
```

**Motivo:** CI usa database temporaneo che viene distrutto dopo ogni run.

### Local Development NON PUÒ

```bash
# ❌ MAI in local (database persistente)
php artisan migrate:fresh
```

**Motivo:** Local usa database persistente che DEVE rimanere.

---

## 📚 Alternative Corrette

### Voglio "Pulire" il Database

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh

# ✅ CORRETTO
php artisan tinker
>>> Model::whereDate('created_at', '<', now()->subDays(7))->delete()
```

### Voglio "Ricominciare"

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh --seed

# ✅ CORRETTO
# Non serve! Database è già pronto
php artisan test
```

### Ho "Cambiato Schema"

```bash
# ❌ SBAGLIATO
php artisan migrate:fresh

# ✅ CORRETTO
php artisan make:migration modify_table
php artisan migrate  # SOLO la nuova!
```

---

## ✅ Checklist Sviluppatore

Prima di ogni comando database:

- [ ] Il comando distrugge dati?
- [ ] C'è alternativa non distruttiva?
- [ ] È davvero necessario?
- [ ] Sono in local (NO fresh!) o CI (OK fresh)?
- [ ] Ho letto `DATABASE-PERSISTENT-PHILOSOPHY.md`?

**Se anche UN dubbio → NON eseguire!**

---

## 🎯 Conclusione

### Regola Definitiva

**`php artisan migrate:fresh` è VIETATO in local development.**

**Alternative:**
- Setup iniziale: `migrate` + `db:seed` (SOLO prima volta)
- Sviluppo: `test` (sempre)
- Nuove migrations: `migrate` (NO fresh)
- Fix dati: `tinker` + query manuali

### Filosofia

> "Il database persistente è un asset, non un ostacolo."

---

**RICORDA:** MAI migrate:fresh! 🚫

**Vedi anche:**
- [`DATABASE-PERSISTENT-PHILOSOPHY.md`](./DATABASE-PERSISTENT-PHILOSOPHY.md) - Filosofia completa
- [`testing-philosophy.md`](./testing-philosophy.md) - Testing approach

---

*"migrate:fresh is the enemy of persistent data. Be smart, preserve your database." - Questo Progetto*
