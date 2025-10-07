# Configurazione Testing Environment

## Panoramica

Il progetto utilizza **Pest PHP** come framework di testing con un database SQLite separato per l'ambiente di test.

## File di Configurazione

### `.env.testing`

File di configurazione dedicato per l'ambiente di testing che garantisce l'isolamento completo dal database di sviluppo.

**Caratteristiche principali**:
- Database SQLite separato: `database/testing.sqlite`
- Cache in memory (array)
- Queue sincrona
- Mail in modalità array (non invia email reali)
- Session in memory
- BCRYPT_ROUNDS ridotto a 4 per velocizzare i test
- Servizi disabilitati: Pulse, Telescope, Nightwatch

### `phpunit.xml`

Configurazione PHPUnit/Pest che definisce:
- Test suites: `Unit` e `Feature`
- Database in-memory (`:memory:`) come fallback
- Variabili d'ambiente per testing

**Nota**: Quando viene utilizzato `.env.testing`, il database SQLite specificato in quel file avrà la precedenza sul valore `:memory:` definito in `phpunit.xml`.

## Database di Test

### Strategia Database

Il progetto supporta **due modalità** per il database di test:

#### 1. SQLite su File (`.env.testing`)
- **Database**: `database/testing.sqlite`
- **Vantaggio**: Persistenza tra test run (utile per debug)
- **Uso**: Esecuzione normale dei test

```bash
php artisan test
# oppure
composer test
```

#### 2. SQLite In-Memory (`phpunit.xml`)
- **Database**: `:memory:`
- **Vantaggio**: Più veloce, nessuna persistenza
- **Uso**: Viene usato se `.env.testing` non esiste o non specifica `DB_DATABASE`

### RefreshDatabase Trait

Tutti i test utilizzano il trait `RefreshDatabase` (configurato in `tests/Pest.php:15`):

```php
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature', 'Unit');
```

**Comportamento**:
- Prima di ogni test, esegue le migrations
- Dopo ogni test, effettua il rollback (database pulito)
- Garantisce isolamento totale tra i test

## Pest PHP Configuration

### `tests/Pest.php`

File di configurazione Pest che definisce:

```php
// Estende TestCase e usa RefreshDatabase per tutti i test
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature', 'Unit');
```

**Vantaggi**:
- Tutti i test Feature e Unit hanno automaticamente `RefreshDatabase`
- Non serve dichiarare manualmente il trait in ogni test
- Semplifica la scrittura dei test

## Esecuzione Test

### Comandi Disponibili

```bash
# Esegui tutti i test con Pest
composer test

# Esegui direttamente con artisan
php artisan test

# Esegui test specifici
php artisan test --filter=NomeTest

# Esegui solo test Feature
php artisan test tests/Feature

# Esegui solo test Unit
php artisan test tests/Unit

# Esegui con coverage
php artisan test --coverage
```

### Workflow Test

1. **Caricamento configurazione**: Laravel carica `.env.testing`
2. **Creazione database**: Se `database/testing.sqlite` non esiste, viene creato automaticamente
3. **Migration**: Il trait `RefreshDatabase` esegue le migrations
4. **Esecuzione test**: Pest esegue i test
5. **Cleanup**: Database viene pulito dopo ogni test

## Configurazioni Specifiche Testing

### Cache
```env
CACHE_STORE=array
```
Cache in memoria, non persistente.

### Queue
```env
QUEUE_CONNECTION=sync
```
Job eseguiti immediatamente in modo sincrono.

### Mail
```env
MAIL_MAILER=array
```
Email salvate in array, non inviate realmente.

### Session
```env
SESSION_DRIVER=array
```
Sessioni in memoria per i test.

### BCRYPT
```env
BCRYPT_ROUNDS=4
```
Ridotto da 12 a 4 per velocizzare hash di password nei test.

## Best Practices

### 1. Isolamento Database
✅ **Fatto**: Database di test separato da quello di sviluppo
- Dev: `database/database.sqlite`
- Test: `database/testing.sqlite`

### 2. RefreshDatabase
✅ **Fatto**: Configurato globalmente in `tests/Pest.php`
- Ogni test inizia con database pulito
- Migrations eseguite automaticamente

### 3. Environment Isolation
✅ **Fatto**: File `.env.testing` dedicato
- Nessuna interferenza con `.env` di sviluppo
- Configurazioni ottimizzate per velocità

### 4. No Side Effects
✅ **Fatto**: Servizi esterni mockati
- Mail non inviate (array driver)
- Cache in memoria
- Queue sincrona

## Troubleshooting

### Database Locked
Se SQLite restituisce "database locked":

```bash
# Rimuovi il database di test
rm database/testing.sqlite

# Riesegui i test (il database verrà ricreato)
php artisan test
```

### Permission Denied
Se hai problemi di permessi:

```bash
# Verifica permessi directory database
chmod 755 database/
chmod 644 database/*.sqlite
```

### Migrations Non Eseguite
Se le migrations non vengono eseguite:

```bash
# Verifica che RefreshDatabase sia attivo
grep -r "RefreshDatabase" tests/Pest.php

# Forza ricreazione database
rm database/testing.sqlite
php artisan test
```

## Vantaggi Approccio Attuale

1. **Isolamento Completo**: Database di test separato da sviluppo
2. **Velocità**: Configurazioni ottimizzate (BCRYPT_ROUNDS, cache array, etc.)
3. **Affidabilità**: RefreshDatabase garantisce test deterministici
4. **Debugging**: SQLite su file permette ispezione post-test se necessario
5. **Zero Setup**: Prima esecuzione crea automaticamente il database

## Code Quality Tools

### PHPInsights

PHPInsights è configurato per analizzare la qualità del codice con metriche su:
- **Code**: commenti, struttura classi/funzioni
- **Complexity**: complessità ciclomatica media
- **Architecture**: struttura file, classi, interfacce
- **Style**: convenzioni coding style e security issues

**Esecuzione**:
```bash
# Esegui PHPInsights standalone
composer insights

# Esegui tutti gli strumenti di analisi (PHPStan + PHPMD + PHPInsights)
composer analyse
```

**Configurazione**: `config/insights.php`
- Preset: `laravel`
- Esclusioni: `tests`, `database`, `config`, `vendor`, etc.
- Regole disabilitate per compatibilità Laravel

**Soglie minime** (configurate in `composer.json`):
- Quality: 80%
- Complexity: 80%
- Architecture: 80%
- Style: 80%

## Riferimenti

- **Pest PHP**: [https://pestphp.com/](https://pestphp.com/)
- **Laravel Testing**: [https://laravel.com/docs/12.x/testing](https://laravel.com/docs/12.x/testing)
- **RefreshDatabase**: [https://laravel.com/docs/12.x/database-testing#resetting-the-database-after-each-test](https://laravel.com/docs/12.x/database-testing#resetting-the-database-after-each-test)
- **PHPInsights**: [https://phpinsights.com/](https://phpinsights.com/)
