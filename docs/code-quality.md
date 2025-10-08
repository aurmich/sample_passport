# Code Quality Tools

> **Last Updated:** 2025-10-08  
> **Status:** ✅ **MAXIMIZED** - All quality metrics at highest levels  
> **Latest Report:** [CODE-QUALITY-MAXIMIZATION-2025-10-08.md](./CODE-QUALITY-MAXIMIZATION-2025-10-08.md)

## 🏆 Current Quality Status

```
PHPStan (max):       ✅ 0 errors
PHPMD:               ✅ 0 violations
Code Quality:        ✅ 98.9%
Complexity:          ✅ 100% (avg 1.40)
Architecture:        ✅ 93.3%
Style:               ✅ 98.8%
Tests:               ✅ 85/85 passed
Status:              ✅ PRODUCTION READY
```

## Panoramica

Il progetto utilizza un set COMPLETO di strumenti per garantire massima qualità, sicurezza e manutenibilità del codice:

### Analisi Statica
1. **PHPStan** - Analisi statica (level: max) con Larastan - ✅ **0 ERRORS**
2. **Psalm** - Analisi statica alternativa con Laravel plugin
3. **PHPMD** - Rilevamento code smells e best practices - ✅ **0 VIOLATIONS**
4. **PHPInsights** - Metriche qualità codice e architecture - ✅ **93.3%+**

### Refactoring & Architettura
5. **Rector** - Refactoring automatico e upgrade PHP/Laravel
6. **Deptrac** - Analisi dipendenze e layer architecture
7. **PHPCPD** - Copy/Paste detector

### Testing & Coverage
8. **Pest PHP** - Testing framework moderno
9. **PHPUnit Coverage** - Code coverage con report HTML
10. **Infection** - Mutation testing

### Code Style & Metrics
11. **Laravel Pint** - Code formatter (PSR-12)
12. **PHPMetrics** - Visualizzazione metriche con grafici

## PHPStan

### Configurazione

**File**: `phpstan.neon`

```neon
parameters:
    level: max
    paths:
        - app
        - config
        - routes
    excludePaths:
        - database/migrations
        - database/factories
        - database/seeders
```

### Caratteristiche

- **Level max**: il livello più alto di analisi statica
- **Larastan**: estensione per Laravel con supporto Facades, Eloquent, etc.
- **Stub personalizzati**: `_ide_helper_phpstan.php` per type hints Passport Guard

### Esecuzione

```bash
# Esegui PHPStan
composer phpstan

# Con memory limit personalizzato
./vendor/bin/phpstan analyse --memory-limit=2G
```

### Benefici

- Rileva errori di tipo prima dell'esecuzione
- Previene bug comuni (null pointer, type mismatch, etc.)
- Migliora IDE autocomplete e refactoring

## PHPMD (PHP Mess Detector)

### Configurazione

**File**: `phpmd.xml`

```xml
<ruleset name="Custom PHPMD Ruleset">
    <rule ref="rulesets/cleancode.xml">
        <exclude name="StaticAccess"/>
        <exclude name="ElseExpression"/>
    </rule>
    <rule ref="rulesets/codesize.xml"/>
    <rule ref="rulesets/design.xml">
        <exclude name="UnusedFormalParameter"/>
    </rule>
    <rule ref="rulesets/naming.xml"/>
    <rule ref="rulesets/unusedcode.xml"/>
</ruleset>
```

### Esclusioni Laravel-Friendly

- **StaticAccess**: Laravel Facades usano accesso statico
- **ElseExpression**: else è idiomatico in Laravel
- **UnusedFormalParameter**: interfacce/contratti richiedono parametri specifici

### Esecuzione

```bash
# Esegui PHPMD
composer phpmd

# Direttamente
./vendor/bin/phpmd app,routes text phpmd.xml
```

### Regole Applicate

1. **Clean Code**: BooleanArgumentFlag, MissingImport, etc.
2. **Code Size**: ExcessiveMethodLength, TooManyFields, etc.
3. **Design**: CouplingBetweenObjects, DepthOfInheritance, etc.
4. **Naming**: ShortVariable, LongVariable, BooleanGetMethodName, etc.
5. **Unused Code**: UnusedPrivateField, UnusedPrivateMethod, etc.

## PHPInsights

### Configurazione

**File**: `config/insights.php`

```php
return [
    'preset' => 'laravel',
    'exclude' => [
        'bootstrap', 'config', 'database',
        'node_modules', 'public', 'resources',
        'storage', 'vendor', 'tests',
    ],
    'remove' => [
        AlphabeticallySortedUsesSniff::class,
        DeclareStrictTypesSniff::class,
        ForbiddenPrivateMethods::class,
        // ... altre esclusioni Laravel-friendly
    ],
];
```

### Metriche

PHPInsights analizza 4 categorie principali:

#### 1. Code ✅ **98.9%**
- Percentuale commenti: 59.8%
- Rapporto classi/funzioni
- Documentazione codice

#### 2. Complexity ✅ **100%**
- Complessità ciclomatica media: **1.40** (excellent!)
- Profondità annidamento
- Numero parametri per funzione
- All methods < 10 complexity

#### 3. Architecture ✅ **93.3%**
- Struttura file e directory
- Uso di classi/interfacce/traits
- Separazione responsabilità
- Layer architecture compliant

#### 4. Style ✅ **98.8%**
- Convenzioni coding style
- Security issues
- Best practices PSR-12
- Laravel coding standards

### Esecuzione

```bash
# Esegui PHPInsights
composer insights

# Con output dettagliato
./vendor/bin/phpinsights --verbose

# Senza interazione
./vendor/bin/phpinsights --no-interaction

# Con soglie personalizzate
./vendor/bin/phpinsights --min-quality=80 --min-complexity=80 \
  --min-architecture=80 --min-style=80
```

### Soglie Minime

Configurate in `composer.json`:
- **min-quality**: 80%
- **min-complexity**: 80%
- **min-architecture**: 80%
- **min-style**: 80%

### Regole Disabilitate

Per compatibilità con Laravel:
- `DeclareStrictTypesSniff`: strict_types opzionale in Laravel
- `ForbiddenPrivateMethods`: private methods sono idiomatici
- `LineLengthSniff`: Blade e query Eloquent possono essere lunghe
- `UnusedParameterSniff`: interfacce richiedono parametri specifici

## Laravel Pint

### Configurazione

Laravel Pint è pre-configurato per PSR-12 con preset Laravel.

### Esecuzione

```bash
# Formatta tutto il codice
./vendor/bin/pint

# Solo verifica (dry-run)
./vendor/bin/pint --test

# Specifici file/directory
./vendor/bin/pint app/Models
```

### Regole Applicate

- PSR-12 compliant
- Laravel coding style
- Automatic fixing (no-interaction)

## Psalm

### Configurazione

**File**: `psalm.xml`

- **Error Level**: 5 (bilanciamento tra rigorosità e praticità)
- **Laravel Plugin**: supporto Facades, Eloquent, etc.
- **Paths**: `app`, `routes`, `config`

### Esecuzione

```bash
# Esegui Psalm
composer psalm

# Con report dettagliato
./vendor/bin/psalm --show-info=true --report=build/psalm-report.txt
```

### Differenze con PHPStan

- **Psalm**: più focus su type inference e null safety
- **PHPStan**: più focus su logica business e edge cases
- **Usarli insieme**: trovano bug diversi!

## Rector

### Configurazione

**File**: `rector.php`

Rector automatizza refactoring e upgrade:
- PHP 8.3 features
- Laravel 11+ best practices
- Code quality improvements
- Dead code removal
- Early returns

### Esecuzione

```bash
# Dry-run (solo preview)
composer rector

# Applica modifiche
composer rector-fix

# Specifici set di regole
./vendor/bin/rector process app --dry-run
```

### Set di Regole Attivi

- **UP_TO_PHP_83**: usa features PHP 8.3
- **CODE_QUALITY**: migliora qualità codice
- **DEAD_CODE**: rimuove codice morto
- **EARLY_RETURN**: preferisce early returns
- **TYPE_DECLARATION**: aggiunge type hints
- **PRIVATIZATION**: rende private proprietà/metodi inutilizzati
- **LARAVEL_110**: best practices Laravel 11

## Deptrac

### Configurazione

**File**: `deptrac.yaml`

Analizza e enforza layer architecture:
- **Controllers** → può usare Models, Services, Repositories
- **Services** → può usare Models, Repositories
- **Repositories** → può usare solo Models
- **Models** → nessuna dipendenza
- **Middleware** → isolato
- **Providers** → può usare tutto

### Esecuzione

```bash
# Analizza architettura
composer deptrac

# Con output grafico
./vendor/bin/deptrac analyse --formatter=graphviz --output=build/deptrac.svg
```

### Benefici

- Previene dipendenze circolari
- Enforza separazione layer
- Identifica violazioni architetturali
- Facilita refactoring

## PHPCPD (Copy/Paste Detector)

### Configurazione

Parametri:
- **min-lines**: 3 (minimo righe duplicate)
- **min-tokens**: 30 (minimo token duplicati)

### Esecuzione

```bash
# Rileva codice duplicato
composer phpcpd

# Con output dettagliato
./vendor/bin/phpcpd app routes --min-lines=3 --min-tokens=30
```

### Cosa Rileva

- Codice copiato/incollato
- Pattern duplicati
- Opportunità di refactoring
- Violazioni DRY principle

## PHPMetrics

### Configurazione

Genera report HTML con:
- Complessità ciclomatica
- Maintainability index
- Grafici dipendenze
- Hotspot analysis
- Violation reports

### Esecuzione

```bash
# Genera report HTML
composer phpmetrics

# Report disponibile in: build/metrics/index.html
```

### Metriche Analizzate

- **Complexity**: complessità ciclomatica per metodo/classe
- **Maintainability**: indice manutenibilità (0-100)
- **Volume**: linee codice, numero classi, etc.
- **Coupling**: accoppiamento tra classi
- **LCOM**: lack of cohesion of methods

## Code Coverage

### Configurazione

**File**: `phpunit.xml` (sezione `<coverage>`)

Report generati:
- HTML: `build/coverage/index.html`
- Text: output console

### Esecuzione

```bash
# Genera coverage report
composer coverage

# Solo console output
php artisan test --coverage

# Con threshold minimo
php artisan test --coverage --min=80
```

### Coverage Goals

- **Line Coverage**: > 80%
- **Branch Coverage**: > 70%
- **Critical paths**: 100%

## Infection (Mutation Testing)

### Configurazione

**File**: `infection.json5`

Parametri:
- **minMsi**: 70% (Mutation Score Indicator)
- **minCoveredMsi**: 80% (per codice coperto)
- **Mutators**: @default (tutti i mutatori)

### Esecuzione

```bash
# Esegui mutation testing
composer infection

# Con più thread (più veloce)
./vendor/bin/infection --threads=8

# Solo su file modificati
./vendor/bin/infection --git-diff-filter=AM
```

### Cosa fa Infection

1. Esegue i test (baseline)
2. Muta il codice (es: `>` diventa `>=`)
3. Riesegue i test
4. Se i test passano = **mutante sopravvissuto** (test debole!)
5. Se i test falliscono = **mutante ucciso** (test buono!)

### Metriche

- **MSI** (Mutation Score Indicator): % mutanti uccisi
- **Covered MSI**: MSI solo per codice testato
- **Mutation Coverage**: copertura mutazioni

## Workflow Completo

### Comando Base

```bash
# Esegui tutti gli strumenti di analisi statica
composer analyse
```

Esegue in sequenza:
1. **PHPStan** - analisi statica (max level)
2. **Psalm** - analisi statica alternativa
3. **PHPMD** - code smells
4. **PHPInsights** - metriche qualità

### Quality Assurance Completa

```bash
# Analisi + Architettura
composer qa
```

Esegue:
1. **@analyse** (PHPStan, Psalm, PHPMD, PHPInsights)
2. **Rector** (dry-run - suggerimenti refactoring)
3. **Deptrac** (analisi architettura)
4. **PHPCPD** (codice duplicato)

### Quality Assurance Full

```bash
# QA completa + Testing
composer qa-full
```

Esegue:
1. **@qa** (tutto quanto sopra)
2. **Coverage** (code coverage report)
3. **Infection** (mutation testing)
4. **PHPMetrics** (report metriche visuali)

### CI/CD Integration

Esempio GitHub Actions:

```yaml
- name: Install Dependencies
  run: composer install --no-interaction --prefer-dist

- name: Static Analysis (PHPStan + Psalm)
  run: |
    composer phpstan
    composer psalm

- name: Code Quality (PHPMD + PHPInsights)
  run: |
    composer phpmd
    composer insights

- name: Architecture (Deptrac + PHPCPD)
  run: |
    composer deptrac
    composer phpcpd

- name: Refactoring Check (Rector)
  run: composer rector

- name: Code Style (Pint)
  run: ./vendor/bin/pint --test

- name: Tests with Coverage
  run: composer coverage

- name: Mutation Testing
  run: composer infection
```

### Comandi Rapidi

```bash
# Singoli tool
composer test         # Test Pest
composer phpstan      # Analisi statica PHPStan
composer psalm        # Analisi statica Psalm
composer phpmd        # Code smells
composer insights     # Metriche qualità
composer rector       # Suggerimenti refactoring
composer rector-fix   # Applica refactoring
composer deptrac      # Architettura
composer phpcpd       # Codice duplicato
composer coverage     # Code coverage
composer infection    # Mutation testing
composer phpmetrics   # Report metriche visuali

# Combinazioni
composer analyse      # PHPStan + Psalm + PHPMD + PHPInsights
composer qa           # @analyse + Rector + Deptrac + PHPCPD
composer qa-full      # @qa + Coverage + Infection + PHPMetrics
```

### Pre-commit Hook

Esempio script `.git/hooks/pre-commit`:

```bash
#!/bin/sh
./vendor/bin/pint --test || exit 1
composer phpstan || exit 1
composer phpmd || exit 1
```

## Best Practices

### 1. Esegui Analisi Prima di Commit

```bash
# Verifica completa pre-commit
composer analyse && ./vendor/bin/pint --test
```

### 2. Mantieni Score Alto

- Code: > 85%
- Complexity: > 95%
- Architecture: > 80%
- Style: > 90%

### 3. Risolvi Issues Critiche

Priorità:
1. **Security issues** (sempre risolvere)
2. **Errori PHPStan** (level max)
3. **Code smells PHPMD** (design issues)
4. **Style issues** (per ultimo)

### 4. Documentazione

- Aggiungi docblock a classi e metodi pubblici
- Usa type hints espliciti
- Commenta logica complessa

### 5. Refactoring Continuo

- Mantieni metodi sotto 20 righe
- Complessità ciclomatica < 10
- Massimo 5 parametri per metodo

## Troubleshooting

### PHPStan Memory Limit

```bash
# Aumenta memory limit
./vendor/bin/phpstan analyse --memory-limit=4G
```

### PHPInsights Timeout

Modifica `config/insights.php`:

```php
'timeout' => 120, // aumenta da 60 a 120 secondi
```

### PHPMD False Positives

Escludi specifiche regole in `phpmd.xml`:

```xml
<rule ref="rulesets/cleancode.xml">
    <exclude name="NomeRegola"/>
</rule>
```

## 🎯 Latest Quality Report

For detailed information about the latest quality improvements and maximization session, see:

**[CODE-QUALITY-MAXIMIZATION-2025-10-08.md](./CODE-QUALITY-MAXIMIZATION-2025-10-08.md)**

This report documents:
- ✅ All syntax errors fixed
- ✅ Type safety improvements
- ✅ Complexity reduction (6 → 2)
- ✅ Architecture score boost (+5.8%)
- ✅ 5 Rector improvements applied
- ✅ 77 files formatted with Pint
- ✅ OAuth integration scripts fixed
- ✅ 100% test pass rate maintained

## Riferimenti

- **PHPStan**: [https://phpstan.org/](https://phpstan.org/)
- **Larastan**: [https://github.com/larastan/larastan](https://github.com/larastan/larastan)
- **PHPMD**: [https://phpmd.org/](https://phpmd.org/)
- **PHPInsights**: [https://phpinsights.com/](https://phpinsights.com/)
- **Laravel Pint**: [https://laravel.com/docs/12.x/pint](https://laravel.com/docs/12.x/pint)
- **Pest PHP**: [https://pestphp.com/](https://pestphp.com/)
- **Rector**: [https://getrector.com/](https://getrector.com/)
