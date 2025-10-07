# PassportTest - Progetto di Test Laravel Passport

## Panoramica
Progetto di test per implementazione Laravel Passport con autenticazione OAuth2. Il progetto utilizza Laravel 12 e Laravel Passport 13.2 per gestire l'autenticazione API.

## Struttura del Progetto
```
/var/www/_bases/passporttest/
├── app/                    # Applicazione Laravel
├── bootstrap/              # File di bootstrap
├── config/                 # File di configurazione
├── database/               # Migrazioni e seeders
├── docs/                   # Documentazione del progetto
├── public/                 # File pubblici
├── resources/              # Viste e assets
├── routes/                 # Definizione route
│   ├── api.php            # Route API (problema identificato)
│   └── web.php            # Route web
├── storage/                # File di storage
├── tests/                  # Test automatizzati
└── vendor/                 # Dipendenze Composer
```

## Problemi Identificati

### 1. Route API Non Abilitate
**Problema**: Le route API definite in `routes/api.php` non vengono caricate da Laravel.

**Causa**: In Laravel 11, la configurazione delle route è cambiata. Il file `bootstrap/app.php` non include le route API di default.

**Soluzione**: Modificare `bootstrap/app.php` per includere le route API.

### 2. Route Passport in Passport 13
**Nota**: Con Passport 13 le route vengono registrate automaticamente. Il metodo `Passport::routes()` è stato rimosso e non va usato.

**Configurazione richiesta**:
- Assicurarsi che il guard `api` usi il driver `passport` in `config/auth.php`
- Non chiamare `Passport::routes()` nel `AppServiceProvider`
- Verificare che `bootstrap/app.php` includa `api: __DIR__.'/../routes/api.php'`

Vedi anche: `./passport-13.md`

## Dipendenze Principali
- **Laravel Framework**: ^12.0
- **Laravel Passport**: ^13.2 (OAuth2 server)
- **Spatie Laravel Permission**: ^6.21 (gestione permessi)
- **Testing**: Pest PHP v3.8
- **Database**: SQLite (dev e test separati)
- **Code Quality**: PHPStan (max), PHPMD, PHPInsights

## Configurazione API
Le route API sono configurate per utilizzare il middleware `auth:api` per l'autenticazione OAuth2.

### Route API Disponibili
- `GET /api/test` - Endpoint di test per verificare autenticazione

## Stato del Progetto
- ✅ Laravel 12 installato
- ✅ Laravel Passport 13.2 installato
- ✅ Route API abilitate
- ✅ Route Passport abilitate
- ✅ Configurazione OAuth2 funzionante

## Prossimi Passi
1. ✅ Abilitare route API in `bootstrap/app.php`
2. ✅ Abilitare route Passport in `AppServiceProvider`
3. Configurare client OAuth2
4. ✅ Testare autenticazione API
5. ✅ Implementare endpoint di test

## Note Tecniche
- Il progetto utilizza SQLite come database di default
- **Database separati**:
  - Sviluppo: `database/database.sqlite`
  - Testing: `database/testing.sqlite` (configurato in `.env.testing`)
- Le route API utilizzano il prefisso `/api/`
- L'autenticazione è gestita tramite Laravel Passport
- Il middleware `auth:api` gestisce l'autenticazione OAuth2
- Testing con Pest PHP e RefreshDatabase trait

## Testing & Code Quality

### Testing
Vedi `./testing-configuration.md` per dettagli completi:
- File `.env.testing` con database SQLite separato
- Pest PHP per test moderni e leggibili
- RefreshDatabase configurato globalmente
- Cache/Queue/Mail ottimizzati per velocità

### Code Quality
Vedi `./code-quality.md` per dettagli completi:
- **PHPStan** (level max): analisi statica
- **PHPMD**: rilevamento code smells
- **PHPInsights**: metriche qualità e architecture
- **Laravel Pint**: code formatter PSR-12

**Comandi rapidi**:
```bash
composer test         # Esegui tutti i test
composer phpstan      # Analisi statica
composer phpmd        # Code smells
composer insights     # Metriche qualità
composer analyse      # Tutti gli strumenti di analisi
```

## Script utili
- `extras/get_token.php`: script CLI per ottenere un access token via Client Credentials
- `extras/call_api.php`: esempio chiamata `/api/test-client`
- `extras/ping_api.php`: esempio chiamata `/api/ping`

## Permessi con Spatie + Passport
Vedi `./spatie-permission-passport.md` per integrare ruoli/permessi ai Client OAuth ([documentazione Spatie](https://spatie.be/docs/laravel-permission/v6/basic-usage/passport)).
