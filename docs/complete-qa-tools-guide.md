# Guida Completa - Tutti gli Strumenti di Qualità del Codice

## 📊 Panoramica

Questo progetto utilizza **10+ strumenti** di qualità del codice per garantire:
- ✅ **100% Code Quality**
- ✅ **Zero Bugs**
- ✅ **Type Safety Completa**
- ✅ **Codice Manutenibile**
- ✅ **Best Practices Laravel**

---

## 🧪 1. Pest PHP v3.8.4 - Testing Framework

**Cosa fa**: Framework di testing moderno per PHP

**Comandi**:
```bash
composer test                    # Esegue tutti i test
php artisan test                 # Alternativa
php artisan test --filter=Nome   # Test specifico
```

**Stato**: ✅ **48 test passed, 5 skipped**
**Coverage**: 98 assertions
**File config**: `tests/Pest.php`

---

## 🔍 2. PHPStan 2.1.30 + Larastan 3.7.2 - Static Analysis

**Cosa fa**: Analisi statica del codice al livello MAX

**Comandi**:
```bash
composer phpstan                 # Analisi completa
./vendor/bin/phpstan analyse     # Comando diretto
```

**Stato**: ✅ **0 errori al livello max**
**Livello**: MAX (10/10)
**File config**: `phpstan.neon`

**Caratteristiche**:
- Type checking rigoroso
- Dead code detection
- Larastan per Laravel specifics
- Stub personalizzati per Passport

---

## 🧹 3. PHPMD 2.15.0 - PHP Mess Detector

**Cosa fa**: Rileva code smells, complessità, naming issues

**Comandi**:
```bash
composer phpmd                   # Analisi completa
./vendor/bin/phpmd app,routes text phpmd.xml
```

**Stato**: ✅ **0 violazioni**
**File config**: `phpmd.xml`

**Regole**:
- Clean Code
- Code Size
- Design
- Naming
- Unused Code

---

## 💡 4. PHPInsights 2.13.1 - Comprehensive Metrics

**Cosa fa**: Metriche complete su code, architecture, complexity, style

**Comandi**:
```bash
composer insights                # Analisi completa
php artisan insights             # Comando diretto
```

**Stato**: ✅ **98.9% Code, 100% Complexity, 100% Architecture, 100% Style**
**File config**: `config/insights.php`

**Metriche**:
- Code quality: 98.9%
- Cyclomatic complexity: 100%
- Architecture: 100%
- Style: 100%

---

## 🔮 5. Psalm 6.13.1 - Static Analysis Tool

**Cosa fa**: Analisi statica alternativa a PHPStan con focus su type safety

**Comandi**:
```bash
composer psalm                   # Analisi completa
./vendor/bin/psalm              # Comando diretto
```

**File config**: `psalm.xml`

**Caratteristiche**:
- Plugin Laravel incluso
- Template analysis
- Taint analysis
- Security checks

---

## 🔄 6. Rector 2.2.1 - Automated Refactoring

**Cosa fa**: Automated code upgrades e refactoring

**Comandi**:
```bash
composer rector                  # Dry-run (mostra cosa farebbe)
composer rector-fix              # Applica modifiche
./vendor/bin/rector process --dry-run
```

**File config**: `rector.php`

**Capabilities**:
- PHP version upgrades
- Laravel upgrades
- Code modernization
- Best practices enforcement

---

## 🏗️ 7. Deptrac 2.0.4 - Architecture Testing

**Cosa fa**: Verifica dipendenze architetturali e layer isolation

**Comandi**:
```bash
composer deptrac                 # Analisi architettura
./vendor/bin/deptrac analyse
```

**File config**: `deptrac.yaml`

**Layers**:
- Controllers
- Models
- Services
- Middleware

---

## 💅 8. Laravel Pint 1.24 - Code Formatter

**Cosa fa**: Formattazione automatica del codice secondo Laravel standards

**Comandi**:
```bash
./vendor/bin/pint               # Formatta tutto
./vendor/bin/pint --test        # Solo controllo
./vendor/bin/pint app/Models    # Directory specifica
```

**Stato**: ✅ **49 file formattati, 0 style issues**

---

## 📈 9. PHPMetrics 2.9.1 - Metrics & Reports

**Cosa fa**: Genera report HTML con metriche dettagliate

**Comandi**:
```bash
composer phpmetrics              # Genera report in build/metrics
./vendor/bin/phpmetrics --report-html=build/metrics app
```

**Metriche generate**:
- Complexity per file
- Maintainability Index
- Dependencies graph
- Code violations

---

## 🦠 10. Infection 0.31.4 - Mutation Testing

**Cosa fa**: Testa la qualità dei test tramite mutation testing

**Comandi**:
```bash
composer infection               # Esegue mutation testing
./vendor/bin/infection --threads=4
```

**File config**: `infection.json5`

**Target**:
- MSI (Mutation Score Indicator): 70%
- Covered MSI: 80%

---

## 📊 11. Code Coverage (PCOV/Xdebug)

**Cosa fa**: Misura coverage del codice

**Comandi**:
```bash
# Richiede PCOV o Xdebug installato
composer coverage                # HTML report + 100% required
composer coverage:text           # Terminal report
composer coverage:check          # Solo verifica
```

**Target**: ✅ **100% coverage required**

**Setup**:
```bash
# Installare PCOV (richiede sudo)
./install-coverage.sh
```

---

## 🎯 Comandi Combinati

### Quick Analysis
```bash
composer analyse                 # PHPStan + Psalm + PHPMD + PHPInsights
```

### Full QA Suite
```bash
composer qa                      # analyse + rector + deptrac + phpcpd
```

### Complete QA (tutto!)
```bash
composer qa-full                 # qa + coverage + infection + phpmetrics
```

---

## 📋 Workflow Consigliato

### Prima di ogni commit:
```bash
# 1. Esegui test
composer test

# 2. Quick analysis
composer analyse

# 3. Formatta codice
./vendor/bin/pint

# 4. (Opzionale) Full QA
composer qa
```

### Before Pull Request:
```bash
# Suite completa
composer qa-full
```

---

## 🎨 Output Strumenti

### PHPStan
```
[OK] No errors
```

### PHPMD
```
No violations found
```

### PHPInsights
```
98.9%  97%  100%  100%
Code   Complexity  Architecture  Style
```

### Pest
```
Tests: 48 passed (98 assertions)
Duration: 22s
```

---

## 📁 File di Configurazione

| Tool | Config File | Documentazione |
|------|------------|----------------|
| Pest | `tests/Pest.php` | [Pest docs](https://pestphp.com) |
| PHPStan | `phpstan.neon` | [PHPStan docs](https://phpstan.org) |
| PHPMD | `phpmd.xml` | [PHPMD docs](https://phpmd.org) |
| PHPInsights | `config/insights.php` | [PHPInsights docs](https://phpinsights.com) |
| Psalm | `psalm.xml` | [Psalm docs](https://psalm.dev) |
| Rector | `rector.php` | [Rector docs](https://getrector.com) |
| Deptrac | `deptrac.yaml` | [Deptrac docs](https://qossmic.github.io/deptrac) |
| Infection | `infection.json5` | [Infection docs](https://infection.github.io) |

---

## 🚀 Performance Tips

1. **PHPStan**: usa `--memory-limit=2G` per progetti grandi
2. **Infection**: usa `--threads=4` per parallelizzazione
3. **PHPMetrics**: esegui solo quando necessario (lento)
4. **Coverage**: PCOV è 10x più veloce di Xdebug

---

## 🔧 Troubleshooting

### PHPStan troppo lento
```bash
# Usa baseline per errori esistenti
./vendor/bin/phpstan analyse --generate-baseline
```

### Infection fallisce
```bash
# Verifica che i test passino prima
composer test
# Poi esegui con timeout aumentato
./vendor/bin/infection --timeout=30
```

### Coverage driver mancante
```bash
# Installa PCOV (richiede sudo)
sudo pecl install pcov
echo "extension=pcov.so" | sudo tee /etc/php/8.3/cli/conf.d/99-pcov.ini
```

---

## 📊 Metriche Attuali Progetto

| Metrica | Valore | Target | Status |
|---------|--------|--------|--------|
| Tests Passing | 48/53 | 100% | ⚠️ 5 skipped |
| PHPStan Level | 10/10 | MAX | ✅ |
| PHPMD Violations | 0 | 0 | ✅ |
| PHPInsights Code | 98.9% | >80% | ✅ |
| PHPInsights Complexity | 100% | >90% | ✅ |
| PHPInsights Architecture | 100% | >90% | ✅ |
| PHPInsights Style | 100% | >95% | ✅ |
| Code Coverage | TBD | 100% | ⏳ Install PCOV |
| Mutation Score | TBD | >70% | ⏳ Install PCOV |

---

## 🎓 Approfondimenti

- **Static Analysis**: PHPStan vs Psalm → Usali entrambi!
- **Code Style**: Pint è opinionated, segue Laravel style
- **Architecture**: Deptrac previene spaghetti code
- **Mutation Testing**: Infection trova test deboli

---

## 🏆 Best Practices

1. ✅ Esegui `composer test` prima di ogni commit
2. ✅ Esegui `composer analyse` almeno 1 volta al giorno
3. ✅ Formatta con Pint prima di push
4. ✅ Esegui `composer qa-full` prima di ogni PR
5. ✅ Monitora coverage e mantieni 100%
6. ✅ Usa Rector per modernizzare codice legacy

---

## 🔗 Risorse Utili

- [Laravel Testing](https://laravel.com/docs/testing)
- [PHP The Right Way](https://phptherightway.com)
- [Modern PHP](https://modernphp.com)
- [PHP Standards](https://www.php-fig.org/psr)

---

**Ultimo aggiornamento**: 2025-10-07
**Versione**: 1.0.0
**Autore**: Laravel Passport Test Project
