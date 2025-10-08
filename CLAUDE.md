# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project Overview

Laravel 12 application implementing OAuth2 authentication using Laravel Passport 13.2. The project includes:
- **Laravel Framework**: ^12.0
- **Laravel Passport**: ^13.2 (OAuth2 server implementation)
- **Spatie Laravel Permission**: ^6.21 (role/permission management)
- **Database**: SQLite (default)
- **Testing**: Pest PHP v3.8
- **Static Analysis**: PHPStan (level: max) with Larastan
- **Code Quality**: PHPMD with custom ruleset + PHPInsights v2.13

## Development Commands

### Starting Development Server
```bash
composer dev
```
This runs a concurrent process that starts:
- PHP development server (`php artisan serve`)
- Queue worker (`php artisan queue:listen`)
- Pail logs (`php artisan pail`)
- Vite dev server (`npm run dev`)

### Individual Services
```bash
php artisan serve           # Start development server
php artisan queue:listen    # Start queue worker
php artisan pail            # View logs
npm run dev                 # Start Vite dev server
npm run build              # Build assets for production
```

### Testing
```bash
composer test              # Run all tests (clears config first) - using Pest PHP
php artisan test           # Run tests directly
php artisan test --filter TestName  # Run specific test

# Current Status: ✅ 85 tests passing, 5 skipped (known Passport limitation)
```

### Code Coverage
```bash
# 1. Install PCOV driver first (requires sudo):
./install-coverage.sh      # One-time setup script

# 2. Run coverage commands:
composer coverage          # Full HTML report in build/coverage/ (requires 100% coverage)
composer coverage:text     # Terminal coverage report (requires 100% coverage)
composer coverage:check    # Verify 100% coverage without HTML output

# See docs/COVERAGE.md for complete guide to reach 100% coverage
```

### Code Quality & Analysis
```bash
composer phpstan           # Run PHPStan static analysis (level: max)
composer phpmd             # Run PHPMD code analysis
composer insights          # Run PHPInsights comprehensive analysis
composer analyse           # Run PHPStan + PHPMD + PHPInsights
./vendor/bin/pint          # Run Laravel Pint (code formatter)
```

### Database
```bash
php artisan migrate        # Run migrations
php artisan migrate:fresh  # Drop all tables and re-run migrations
php artisan db:seed        # Run seeders
```

### Passport-Specific Commands
```bash
php artisan passport:install           # Install Passport (creates encryption keys and OAuth clients)
php artisan passport:client            # Create new OAuth client
php artisan passport:keys              # Create encryption keys
php artisan route:list --path=oauth    # View Passport OAuth routes
```

### Utility Commands
```bash
php artisan route:list     # List all routes
php artisan tinker         # Interactive REPL
./vendor/bin/pint          # Run Laravel Pint (code formatter)
```

### OAuth Token Testing
```bash
# Get OAuth access token using Client Credentials grant
php extras/get_token.php <client_id> <client_secret> [base_url]

# Or using environment variables:
PASSPORT_CLIENT_ID=3 PASSPORT_CLIENT_SECRET=xxx php extras/get_token.php
```

## Architecture & Key Implementation Details

### Authentication Setup

**API Guard Configuration** (`config/auth.php:43-46`):
```php
'api' => [
    'driver' => 'passport',
    'provider' => 'users',
],
```

**Passport Configuration**:
- Routes are **automatically registered** in Passport 13.2
- Do NOT call `Passport::routes()` in `AppServiceProvider` (deprecated)
- Routes are prefixed with `/oauth/` (e.g., `/oauth/token`, `/oauth/authorize`)

**API Routes Setup** (`bootstrap/app.php`):
```php
->withRouting(
    web: __DIR__.'/../routes/web.php',
    api: __DIR__.'/../routes/api.php',  // Required for API routes to load
    commands: __DIR__.'/../routes/console.php',
    health: '/up',
)
->withMiddleware(function (Middleware $middleware): void {
    // Middleware alias for Passport 13 client credentials
    $middleware->alias([
        'client' => \Laravel\Passport\Http\Middleware\CheckToken::class,
    ]);
})
```

**Important**: In Laravel 12, API routes are NOT loaded by default. The `api` parameter must be explicitly defined in `bootstrap/app.php`.

### API Route Structure

API routes in `routes/api.php` are:
- Automatically prefixed with `/api/`
- Can use `auth:api` middleware for user-based OAuth2 authentication
- Can use `client` middleware for client credentials grant (machine-to-machine)
- Two test endpoints defined:
  - `GET /api/test` - Uses `auth:api`, returns user and client info
  - `GET /api/test-client` - Uses `client` middleware, for client credentials only

### Database Migrations

OAuth tables created by Passport migrations:
- `oauth_auth_codes` - Authorization codes
- `oauth_access_tokens` - Access tokens
- `oauth_refresh_tokens` - Refresh tokens
- `oauth_clients` - OAuth clients
- `oauth_device_codes` - Device codes (OAuth 2.0 Device Authorization)

Standard Laravel tables:
- `users` - User authentication
- `cache`, `jobs`, `sessions` - Laravel infrastructure
- `personal_access_tokens` - Sanctum/Passport personal access tokens

### Laravel 12 Routing Changes

Laravel 12 changed default routing behavior:
- API routes are NOT loaded automatically (unlike Laravel 10)
- Must explicitly define `api:` in `bootstrap/app.php` routing configuration
- Passport routes ARE automatically registered by the service provider
- Middleware aliases must be defined in `withMiddleware()` closure in `bootstrap/app.php`

### Testing Framework

**Pest PHP**: All tests have been migrated from PHPUnit to Pest PHP for better readability and modern syntax.

Test structure:
- `tests/Unit/` - Unit tests using Pest
- `tests/Feature/` - Feature tests using Pest
- `tests/Pest.php` - Pest configuration file with `RefreshDatabase` trait enabled

Key Pest features used:
- `beforeEach()` for setup instead of PHPUnit's `setUp()`
- `test()` function syntax instead of class methods
- `expect()` assertions for fluent, readable assertions
- Automatic `RefreshDatabase` trait for all tests

### Static Analysis & Code Quality

**PHPStan Configuration** (`phpstan.neon`):
- Level: `max` (strictest level)
- Paths analyzed: `app`, `config`, `routes`
- Excluded: `database/migrations`, `database/factories`, `database/seeders`
- Uses Larastan extension for Laravel-specific analysis
- Custom stub file `_ide_helper_phpstan.php` for Passport Guard type hints

**PHPMD Configuration** (`phpmd.xml`):
- Enforces clean code, design patterns, and naming conventions
- Excludes: `StaticAccess` (for Laravel Facades), `ElseExpression`
- Excludes: `UnusedFormalParameter` (for interface implementations)
- Paths analyzed: `app`, `routes`
- Excluded: `database`, `tests`, `config`, `storage`, `vendor`

**PHPInsights Configuration** (`config/insights.php`):
- Comprehensive code quality metrics and insights
- Scores: Code 98.9%, Complexity 100%, Architecture 100%, Style 100%
- Preset: Laravel-optimized
- Excluded directories: `tests`, `database`, `config`, `extras`, `vendor`
- Cyclomatic complexity max: 10
- Configured for Laravel best practices

### Project-Specific Notes

- Italian documentation exists in `docs/` directory (useful context for understanding implementation decisions)
- Custom OAuth token utility script in `extras/get_token.php` for CLI-based token retrieval
- Uses Client Credentials grant flow for machine-to-machine authentication
- API test endpoint at `/api/test` returns both user and client information when authenticated
- All code passes PHPStan max level and PHPMD analysis
- Zero deprecation warnings in tests
