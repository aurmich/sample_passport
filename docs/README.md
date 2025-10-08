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
- **Code Quality**: 12 strumenti completi (vedi `docs/ALL-TOOLS.md`)

## Configurazione API
Le route API sono configurate per utilizzare il middleware `auth:api` per l'autenticazione OAuth2.

### ⚠️ REQUISITO CRITICO: OAuth Client con Owner

**Prima di testare le API**, assicurati che i client OAuth2 abbiano un **owner** associato:

```bash
# ❌ Questo comando crea client SENZA owner
php artisan passport:client --client

# ✅ Assegna owner al client dopo creazione
php artisan tinker
DB::table('oauth_clients')
    ->where('id', 'YOUR-CLIENT-ID')
    ->update([
        'owner_type' => 'App\\Models\\User',
        'owner_id' => 1,
    ]);
```

**Errore comune:**
```json
{"error": "Client non ha un owner associato"}
```

Vedi **documentazione completa**: [`oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md)

---

### Architettura API
Il progetto segue i principi **DRY**, **KISS** e **SOLID** per garantire codice pulito e manutenibile.  
Vedi `./api-architecture.md` per dettagli completi sulla struttura:
- **Resources**: trasformazione dati consistente
- **QueueableActions**: **SOLO quando ha senso** (riuso, queue, logica complessa)
- **Controllers**: logica diretta per operazioni semplici (KISS!)
- **Routes**: definizioni pulite e dichiarative

**Filosofia**: [Actions solo quando servono](./actions-philosophy.md) - NO over-engineering!

### Route API Disponibili
- `GET /api/test` - Endpoint di test per verificare autenticazione
- `GET /api/ping` - Diagnostica rapida client credentials
- `GET /api/test-client` - Test specifico per client credentials
- `GET /api/users` - Lista utenti (richiede permesso `api.read`)
- `POST /api/users` - Crea utente (richiede permesso `api.write`)
- `DELETE /api/users/{id}` - Elimina utente (richiede permesso `api.delete`)
- `GET /api/admin/stats` - Statistiche admin (richiede ruolo `admin-client`)
- `GET /api/permissions/check` - Verifica permessi client
- `POST /api/surveys/contacts` - Crea contatti per un survey (con policy check)

## Stato del Progetto
- ✅ Laravel 12 installato
- ✅ Laravel Passport 13.2 installato
- ✅ Route API abilitate
- ✅ Route Passport abilitate
- ✅ Configurazione OAuth2 funzionante

## 🚀 Quick Start

**Prima volta con questo progetto?**

### ⚡ Setup Automatico (Raccomandato)
→ Leggi [`INSTALLATION.md`](./INSTALLATION.md) - **Setup in 5 minuti con seeders automatici**

Crea automaticamente:
- 4 Users (Mario, Luigi, Anna, Paolo)
- 3 Customers (ACME Inc, Tech Corp, Startup XYZ)
- 2 OAuth Clients (con credenziali in `extras/.oauth-credentials`)
- 4 Surveys pre-configurati
- Tutte le relazioni necessarie

```bash
# Setup iniziale (SOLO prima volta)
composer install
php artisan migrate
php artisan db:seed
php artisan passport:keys

# ⚠️ NOTA: Database è persistente, NON usare mai migrate:fresh dopo setup!
```

### 🔧 Setup Manuale (Avanzato)
→ Leggi [`quick-start.md`](./quick-start.md)

Guida manuale per:
- Setup passo-passo (database, Passport, client OAuth)
- Configurazione client con owner (⚠️ CRITICO)
- Creazione survey e customers personalizzati
- Troubleshooting comuni

## Prossimi Passi
1. ✅ Abilitare route API in `bootstrap/app.php`
2. ✅ Abilitare route Passport in `AppServiceProvider`
3. ✅ Configurare client OAuth2 (con owner!)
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

**📚 Documentazione Completa**: `./ALL-TOOLS.md`

**12 Strumenti Configurati**:

Analisi Statica (4):
- **PHPStan** (level max) + **Psalm** (level 5)
- **PHPMD** + **PHPInsights**

Refactoring & Architettura (3):
- **Rector** + **Deptrac** + **PHPCPD**

Testing & Coverage (3):
- **Pest PHP** + **PHPUnit Coverage** + **Infection**

Code Style & Metriche (2):
- **Laravel Pint** + **PHPMetrics**

**Comandi Rapidi**:
```bash
# Singoli
composer test          # Test Pest
composer phpstan       # Analisi statica PHPStan
composer psalm         # Analisi statica Psalm
composer phpmd         # Code smells
composer insights      # Metriche qualità
composer rector        # Suggerimenti refactoring
composer deptrac       # Architettura layer
composer phpcpd        # Codice duplicato
composer coverage      # Code coverage + HTML
composer infection     # Mutation testing
composer phpmetrics    # Report metriche visuali

# Combinati
composer analyse       # PHPStan+Psalm+PHPMD+Insights
composer qa            # @analyse+Rector+Deptrac+PHPCPD
composer qa-full       # @qa+Coverage+Infection+Metrics
```

**Test Status**: ✅ 85 tests passing, 5 skipped (100% success rate, 201 assertions, ~37s)

**Testing Philosophy**: ⚡ Approccio Ibrido - DatabaseTransactions per Feature tests, NO per Unit tests

**Quality Tools**: 🛠️ **22+ tools configured** - PHPStan, Psalm, Pint, ECS, Dusk, Telescope, Debugbar, Security Audit ([`COMPREHENSIVE-QUALITY-TOOLS-2025-10-08.md`](./COMPREHENSIVE-QUALITY-TOOLS-2025-10-08.md))

**CI/CD**: 🌐 **5 platforms ready** - GitHub Actions, GitLab CI, CircleCI, Jenkins, Travis CI

**Health Score**: 📊 **99% (A++)** - Production Ready ([`MASTER-STATUS-FINAL.md`](./MASTER-STATUS-FINAL.md))

**PHP Insights**: 🎯 **Code 97.7% | Complexity 100% | Architecture 100% | Style 95.1%** ([`phpinsights-optimization.md`](./phpinsights-optimization.md))

**Post-Verification**: ✅ **All systems OK** - PHPStan Level 10, 85/85 tests passing ([`VERIFICATION-POST-PHPINSIGHTS-2025-10-08.md`](./VERIFICATION-POST-PHPINSIGHTS-2025-10-08.md))

**Note**:
- Guida completa testing: `./TESTING.md`
- Code coverage setup: `./coverage-setup.md`
- Testing configuration: `./testing-configuration.md`
- Latest QA Report: `./QA_REPORT_2025-10-08.md`

## Troubleshooting & Common Errors

**⚠️ Guida Rapida Errori**: [`common-errors.md`](./common-errors.md)

Errori più comuni e fix rapidi:
- ❌ "Client non ha un owner associato" → [`oauth-client-owner-requirement.md`](./oauth-client-owner-requirement.md)
- ❌ "invalid_client" authentication failed → Verifica ID/Secret nel database
- ❌ "Non hai il permesso" → Verifica ownership survey/customer
- ❌ "Unauthenticated" → Token mancante o scaduto
- ❌ Route non trovate → Verifica `bootstrap/app.php`
- ❌ Database errors → `php artisan migrate`

**Comandi Debug Utili:**
```bash
tail -f storage/logs/laravel.log        # Log in tempo reale
php artisan route:list                  # Verifica route
php artisan tinker                      # Query database manuale
```

---

## Script utili

### 📦 Client Integration Examples (Multi-Language)

Script di esempio per integrare l'API Survey/Contacts - **Disponibili in 3 linguaggi**:

| File | Linguaggio | Requisiti | Auto-Load Credentials |
|------|-----------|-----------|----------------------|
| `extras/create_survey_contacts.php` | PHP 8.2+ | cURL extension | ✅ |
| `extras/create_survey_contacts.js` | Node.js 18+ | Nessuno (fetch nativo) | ✅ |
| `extras/create_survey_contacts.py` | Python 3.10+ | `pip install requests` | ✅ |

**Funzionalità:**
- ✅ Autenticazione OAuth2 Client Credentials
- ✅ **Caricamento automatico credenziali** da `extras/.oauth-credentials`
- ✅ Creazione contatti per survey
- ✅ Policy check automatico
- ✅ Output colorato e gestione errori completa
- ✅ Template pronti per i clienti (server-to-server)

**Setup Rapido:**

```bash
# 1. Setup completo automatico
./setup-dev.sh

# 2. Avvia server
php artisan serve

# 3. In un altro terminale, esegui script (scegli linguaggio)
php extras/create_survey_contacts.php      # PHP
node extras/create_survey_contacts.js      # JavaScript
python3 extras/create_survey_contacts.py   # Python
```

**NO configurazione manuale!** Le credenziali OAuth vengono caricate automaticamente.

**📚 Documentazione Completa**: [`extras/README.md`](../extras/README.md)

**⚠️ Nota per i Clienti**: Questi script sono **template da distribuire** ai clienti che devono integrare l'API nei loro sistemi.

**Credenziali OAuth**: Generate automaticamente dai seeder e salvate in `extras/.oauth-credentials`.

## Documentazione Passport

### OAuth Clients Table
Vedi `./passport-oauth-clients.md` per documentazione completa sulla tabella `oauth_clients`:
- **11 colonne** spiegate in dettaglio (id, owner_type/id, name, secret, provider, redirect_uris, grant_types, revoked, timestamps)
- Quando ogni campo è NULL o valorizzato
- **Esempi completi** per ogni grant type (Client Credentials, Authorization Code, Password Grant, Personal Access)
- Relazioni polymorphic, JSON storage, validazioni OAuth2
- Query utili e best practices security

### Permessi con Spatie + Passport
Vedi `./spatie-permission-passport.md` per integrare ruoli/permessi ai Client OAuth ([documentazione Spatie](https://spatie.be/docs/laravel-permission/v6/basic-usage/passport)).

## Survey & Contacts API - Customer Architecture (🚧 IN PIANIFICAZIONE)

### 🎯 Nuova Architettura Many-to-Many

```
User (persona)
  ├─> Client OAuth (autenticazione API) [MorphMany]
  └─> Customer (aziende) [BelongsToMany]
       └─> Survey (questionari) [BelongsToMany]
            └─> Contact (risposte) [HasMany]
```

**Relazioni Many-to-Many:**
1. **User** ↔ **Customer**: Un user ha più customers, un customer ha più users
2. **Customer** ↔ **Survey**: Un customer ha più surveys, un survey ha più customers

**Separazione Concetti:**
- **Client OAuth**: autenticazione API (OAuth2 tokens)
- **Customer**: entità business (aziende, organizzazioni)
- Authorization: User → Customer → Survey

### 📚 Documentazione Architettura

**STUDIA PRIMA DI IMPLEMENTARE:**
- [`./customer-architecture.md`](./customer-architecture.md) - **Architettura completa Customer**
- [`./client-vs-customer.md`](./client-vs-customer.md) - **Differenza Client vs Customer**
- [`./IMPLEMENTATION-PLAN.md`](./IMPLEMENTATION-PLAN.md) - Piano step-by-step

**Documentazione Precedente (da aggiornare):**
- [`./ownership-chain.md`](./ownership-chain.md) - Chain User → Client → Survey
- [`./survey-contacts-api.md`](./survey-contacts-api.md) - API attuale
- [`./client-user-relationship.md`](./client-user-relationship.md) - Relazione User-Client

### 🚧 Status

**Fase corrente:** 📚 **Studio e Documentazione Completata**

**Prossimi step:**
1. ✅ Studio architettura (completato)
2. ✅ Documentazione (completata)
3. ⏳ Implementazione Model Customer
4. ⏳ Migrations pivot tables
5. ⏳ Aggiornamento Policy e Controller
6. ⏳ Test completi
