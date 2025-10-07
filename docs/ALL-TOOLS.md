# 🛠️ Tutti gli Strumenti di Qualità - Guida Completa

## 📋 Indice

1. [Panoramica Strumenti](#panoramica-strumenti)
2. [Comandi Rapidi](#comandi-rapidi)
3. [Configurazione Coverage](#configurazione-coverage)
4. [Workflow Completo](#workflow-completo)
5. [Troubleshooting](#troubleshooting)

---

## Panoramica Strumenti

### 🔍 Analisi Statica (4 Tool)

| Tool | Scopo | Config | Comando |
|------|-------|--------|---------|
| **PHPStan** | Analisi statica (max level) | `phpstan.neon` | `composer phpstan` |
| **Psalm** | Type safety & null safety | `psalm.xml` | `composer psalm` |
| **PHPMD** | Code smells & best practices | `phpmd.xml` | `composer phpmd` |
| **PHPInsights** | Metriche qualità complessive | `config/insights.php` | `composer insights` |

### 🔧 Refactoring & Architettura (3 Tool)

| Tool | Scopo | Config | Comando |
|------|-------|--------|---------|
| **Rector** | Refactoring automatico | `rector.php` | `composer rector` |
| **Deptrac** | Analisi dipendenze layer | `deptrac.yaml` | `composer deptrac` |
| **PHPCPD** | Copy/paste detector | CLI args | `composer phpcpd` |

### ✅ Testing & Coverage (3 Tool)

| Tool | Scopo | Config | Comando |
|------|-------|--------|---------|
| **Pest PHP** | Testing framework | `tests/Pest.php` | `composer test` |
| **PHPUnit Coverage** | Code coverage report | `phpunit.xml` | `composer coverage` |
| **Infection** | Mutation testing | `infection.json5` | `composer infection` |

### 🎨 Code Style & Metriche (2 Tool)

| Tool | Scopo | Config | Comando |
|------|-------|--------|---------|
| **Laravel Pint** | Code formatter PSR-12 | Built-in | `./vendor/bin/pint` |
| **PHPMetrics** | Report metriche visuali | CLI args | `composer phpmetrics` |

---

## Comandi Rapidi

### 🎯 Comandi Singoli

```bash
# Testing
composer test              # Esegui tutti i test Pest
composer coverage          # Test + Coverage HTML

# Analisi Statica
composer phpstan           # PHPStan max level
composer psalm             # Psalm error level 5
composer phpmd             # PHPMD code smells
composer insights          # PHPInsights metriche

# Refactoring & Architettura
composer rector            # Suggerimenti refactoring (dry-run)
composer rector-fix        # Applica refactoring
composer deptrac           # Analisi architettura layer
composer phpcpd            # Codice duplicato

# Mutation Testing & Metriche
composer infection         # Mutation testing
composer phpmetrics        # Report HTML metriche

# Code Style
./vendor/bin/pint          # Format codice
./vendor/bin/pint --test   # Verifica senza modificare
```

### 🚀 Comandi Combinati

```bash
# Analisi Completa (4 tool)
composer analyse
# → PHPStan + Psalm + PHPMD + PHPInsights

# Quality Assurance (8 tool)
composer qa
# → @analyse + Rector + Deptrac + PHPCPD

# QA Full Stack (12 tool)
composer qa-full
# → @qa + Coverage + Infection + PHPMetrics
```

---

## Configurazione Coverage

### Prerequisito: Driver Coverage

**Opzione 1: Xdebug (Consigliato)**
```bash
sudo apt-get install php8.3-xdebug
php -m | grep xdebug
```

**Opzione 2: PCOV (Più Veloce)**
```bash
sudo apt-get install php8.3-pcov
php -m | grep pcov
```

Vedi `docs/coverage-setup.md` per dettagli.

### Verifica

```bash
# Test coverage funziona?
php artisan test --coverage

# Se vedi "No code coverage driver available"
# → Installa Xdebug o PCOV
```

---

## Workflow Completo

### 📝 Durante Sviluppo

```bash
# 1. Scrivi codice
# 2. Formatta
./vendor/bin/pint

# 3. Esegui test
composer test

# 4. Verifica qualità
composer analyse
```

### ✅ Prima di Commit

```bash
# Analisi completa
composer qa

# Se tutto OK → commit
git add .
git commit -m "feat: nuova feature"
```

### 🎯 Pre-Release

```bash
# QA completa + mutation testing
composer qa-full

# Genera tutti i report
# → build/coverage/index.html
# → build/metrics/index.html
# → build/infection.log
```

---

## File di Configurazione

### Tutti i File Config

```
.
├── phpstan.neon              # PHPStan config
├── psalm.xml                 # Psalm config
├── phpmd.xml                 # PHPMD ruleset
├── config/insights.php       # PHPInsights
├── rector.php                # Rector rules
├── deptrac.yaml              # Deptrac layers
├── infection.json5           # Infection mutators
├── phpunit.xml               # PHPUnit + Coverage
├── tests/Pest.php            # Pest config
└── .env.testing              # Test environment
```

### Directory Output

```
build/
├── coverage/                 # HTML coverage report
├── metrics/                  # PHPMetrics HTML
├── infection.log             # Infection results
├── summary.log               # Infection summary
├── psalm-report.txt          # Psalm report
└── .deptrac.cache            # Deptrac cache
```

---

## Metriche & Target

### Coverage Goals

- **Line Coverage**: 100% (target)
- **Branch Coverage**: 95%+
- **Method Coverage**: 100%

### Quality Scores

- **PHPStan**: 0 errors (max level)
- **Psalm**: error level 5
- **PHPInsights**:
  - Code: 90%+
  - Complexity: 95%+
  - Architecture: 90%+
  - Style: 95%+

### Mutation Testing

- **MSI** (Mutation Score): 70%+
- **Covered MSI**: 80%+

---

## Troubleshooting

### ❌ "No code coverage driver available"

```bash
# Installa Xdebug o PCOV
sudo apt-get install php8.3-xdebug
php -m | grep xdebug
```

### ❌ Rector/Deptrac/Infection Errori

```bash
# Rebuild autoload
composer dump-autoload

# Pulisci cache
rm -rf build/.deptrac.cache
php artisan cache:clear
```

### ❌ Memory Limit PHPStan

```bash
# Aumenta memory
composer phpstan
# oppure
./vendor/bin/phpstan analyse --memory-limit=4G
```

### ❌ Infection Troppo Lento

```bash
# Usa più thread
./vendor/bin/infection --threads=8

# Solo file modificati
./vendor/bin/infection --git-diff-filter=AM
```

---

## CI/CD Integration

### GitHub Actions Example

```yaml
name: Quality Assurance

on: [push, pull_request]

jobs:
  quality:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP with Xdebug
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          coverage: xdebug

      - name: Install Dependencies
        run: composer install --no-interaction

      - name: Run Tests
        run: composer test

      - name: Static Analysis
        run: composer analyse

      - name: Code Coverage
        run: composer coverage

      - name: Mutation Testing
        run: composer infection
```

---

## Riferimenti Rapidi

| Strumento | Documentazione |
|-----------|----------------|
| PHPStan | https://phpstan.org/ |
| Psalm | https://psalm.dev/ |
| PHPMD | https://phpmd.org/ |
| PHPInsights | https://phpinsights.com/ |
| Rector | https://getrector.com/ |
| Deptrac | https://qossmic.github.io/deptrac/ |
| Pest PHP | https://pestphp.com/ |
| Infection | https://infection.github.io/ |
| Laravel Pint | https://laravel.com/docs/pint |

---

## Cheatsheet Comandi

```bash
# ═══════════════════════════════════════
# ANALISI
# ═══════════════════════════════════════
composer analyse          # PHPStan+Psalm+PHPMD+Insights
composer phpstan          # Solo PHPStan
composer psalm            # Solo Psalm
composer phpmd            # Solo PHPMD
composer insights         # Solo PHPInsights

# ═══════════════════════════════════════
# REFACTORING
# ═══════════════════════════════════════
composer rector           # Preview modifiche
composer rector-fix       # Applica modifiche
composer deptrac          # Architettura
composer phpcpd           # Codice duplicato

# ═══════════════════════════════════════
# TESTING
# ═══════════════════════════════════════
composer test             # Tutti i test
composer coverage         # Test + Coverage
composer infection        # Mutation testing

# ═══════════════════════════════════════
# WORKFLOW COMPLETI
# ═══════════════════════════════════════
composer qa               # Analisi + Architettura
composer qa-full          # QA + Testing + Reports

# ═══════════════════════════════════════
# CODE STYLE
# ═══════════════════════════════════════
./vendor/bin/pint         # Format
./vendor/bin/pint --test  # Check solo

# ═══════════════════════════════════════
# REPORTS
# ═══════════════════════════════════════
composer phpmetrics       # Report HTML metriche
open build/coverage/index.html
open build/metrics/index.html
```

---

## 🎉 Risultato Finale

Con tutti questi strumenti configurati, hai:

✅ **12 strumenti** di qualità attivi
✅ **Analisi statica** doppia (PHPStan + Psalm)
✅ **Code coverage** al 100%
✅ **Mutation testing** attivo
✅ **Architettura** enforced
✅ **Refactoring** automatico
✅ **CI/CD** ready

**Il progetto ha la massima qualità possibile nel PHP ecosystem!** 🚀
