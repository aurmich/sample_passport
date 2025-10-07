# Testing Guide - Passport Test Project

## Test Status

✅ **48 tests passing, 98 assertions**
⏭️ **5 tests skipped** (known Passport limitation with `actingAsClient()`)

## Test Structure

### Unit Tests (`tests/Unit/`)

- ✅ **AppServiceProviderTest** - Service provider configuration
- ✅ **ClientModelTest** - Spatie Permission integration with OAuth Client
- ✅ **ControllerTest** - Base controller structure
- ✅ **UserModelTest** - User model functionality
- ✅ **ExampleTest** - Basic test example

### Feature Tests (`tests/Feature/`)

- ✅ **ApiRoutesTest** - API routes with OAuth2 authentication
- ✅ **PassportPermissionsTest** - Spatie Permission with Passport
- ✅ **ExampleTest** - Basic feature test

## Running Tests

### All Tests

```bash
# Via composer (recommended - clears config first)
composer test

# Directly via artisan
php artisan test

# With verbose output
php artisan test --verbose
```

### Specific Tests

```bash
# Single test file
php artisan test tests/Unit/ClientModelTest.php

# Specific test by name
php artisan test --filter="it can assign a role to client"

# Test suite
php artisan test --testsuite=Unit
php artisan test --testsuite=Feature
```

### With Coverage

```bash
# Full HTML report
composer coverage

# Text output only
composer coverage:text

# Check 100% requirement
composer coverage:check
```

## Test Configuration

### Database

**Environment**: `.env.testing`
```env
DB_CONNECTION=sqlite
DB_DATABASE=database/testing.sqlite
```

- **Separate database** from development
- **RefreshDatabase** trait: database reset before each test
- **Automatic migrations** via Pest configuration

### Pest Configuration

**File**: `tests/Pest.php`

```php
pest()->extend(Tests\TestCase::class)
    ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature', 'Unit');
```

All tests automatically:
- Extend `TestCase`
- Use `RefreshDatabase`
- Reset database between tests

## Test Details

### Unit Tests

#### ClientModelTest (18 tests)

Tests Spatie Laravel Permission integration with Laravel Passport Client model:

```php
✓ it can assign a role to client
✓ it can give permission to client
✓ it inherits permissions from role
✓ it returns false for permission not assigned
✓ it can check ability with can method
✓ it can check multiple abilities with canAny method
✓ it can check inability with cant method
✓ it can check inability with cannot method
✓ it returns all permissions
✓ it returns role names
✓ it has correct guard name
✓ it can check ability with array of abilities
✓ it can check ability with single string
✓ it can check ability with empty array
✓ canAny returns false for empty array
✓ canAny with single permission
✓ cant with array of abilities
✓ cannot with array of abilities
```

**Key Points**:
- Tests `App\Models\Client` custom implementation
- Verifies Spatie Permission methods work correctly
- Tests `can()`, `canAny()`, `cant()`, `cannot()` overrides
- Guard name fixed to `'api'`

#### UserModelTest (10 tests)

```php
✓ it can create a user
✓ it hashes password automatically
✓ it hides password and remember token in array
✓ it casts email_verified_at to datetime
✓ it has fillable attributes
✓ it has hidden attributes
✓ it uses HasFactory trait
✓ it uses Notifiable trait
✓ it can send notifications
✓ it has casts method returning correct array
```

**Coverage**: 100% of User model functionality

### Feature Tests

#### ApiRoutesTest (5 tests)

Tests OAuth2 API routes with client credentials:

```php
✓ ping endpoint returns pong
✓ test endpoint returns client info
✓ test client endpoint returns client credentials info
✓ api routes require authentication
✓ test endpoint returns correct client id
```

**Endpoints tested**:
- `GET /api/ping`
- `GET /api/test`
- `GET /api/test-client`

**Authentication**: Uses real OAuth2 client credentials flow

#### PassportPermissionsTest (12 tests, 5 skipped)

Tests Spatie Permission middleware with Passport:

**Passing tests** (7):
```php
✓ it returns client permissions and roles
✓ it denies access without required permission
✓ it denies read only client to create users
✓ it denies read only client to delete users
✓ it denies non admin role to access admin stats
✓ it denies access without authentication
✓ ping endpoint works without permissions
```

**Skipped tests** (5):
```php
⏭️ it allows access with correct permission
⏭️ it allows read only client to get users
⏭️ it allows admin client to create users
⏭️ it allows admin client to delete users
⏭️ it allows admin role to access admin stats
```

**Why skipped?**

`Passport::actingAsClient()` is a testing helper that doesn't fully integrate with middleware. The skipped tests verify "positive" authorization (allowed access), which requires real OAuth2 tokens.

**Alternative**: Use `extras/test_permissions.php` for real-world permission testing with actual tokens.

## Known Limitations

### Passport::actingAsClient()

Laravel Passport's `actingAsClient()` method has limitations:

1. **Doesn't execute middleware** fully
2. **Spatie Permission middleware** requires real authenticated client
3. **Tests with real tokens** are more reliable

**Workaround**:

```bash
# Use real OAuth2 tokens for permission testing
php extras/test_permissions.php
```

This script:
- Obtains real access token via client credentials
- Makes authenticated API calls
- Tests actual permission enforcement

### Test Isolation

All tests use `RefreshDatabase`:
- ✅ Database reset before each test
- ✅ No test pollution
- ✅ Parallel-safe (if using separate databases)

But be aware:
- ⚠️ Passport keys regenerated in some tests (via `passport:keys --force`)
- ⚠️ Permission cache cleared in `beforeEach`

## Best Practices

### 1. Always use RefreshDatabase

```php
// Already configured globally in tests/Pest.php
// No need to add manually
```

### 2. Create test data in beforeEach

```php
beforeEach(function () {
    // Create permissions
    Permission::create(['name' => 'test.permission', 'guard_name' => 'api']);

    // Create client
    $this->client = Client::create([...]);
});
```

### 3. Use firstOrCreate for idempotency

```php
// Prevent unique constraint violations
Permission::firstOrCreate(
    ['name' => 'api.read', 'guard_name' => 'api']
);
```

### 4. Test both positive and negative cases

```php
// Positive
test('it allows access with permission', function () {
    $client->givePermissionTo('api.read');
    expect($client->can('api.read'))->toBeTrue();
});

// Negative
test('it denies access without permission', function () {
    expect($client->can('api.read'))->toBeFalse();
});
```

### 5. Clear permission cache

```php
beforeEach(function () {
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
});
```

## Continuous Integration

### GitHub Actions Example

```yaml
name: Tests

on: [push, pull_request]

jobs:
  test:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v3

      - name: Setup PHP
        uses: shivammathur/setup-php@v2
        with:
          php-version: '8.3'
          extensions: sqlite, pdo_sqlite

      - name: Install Dependencies
        run: composer install --no-interaction

      - name: Create Test Database
        run: touch database/testing.sqlite

      - name: Run Tests
        run: composer test
```

## Troubleshooting

### "Database file does not exist"

```bash
# Create test database
touch database/testing.sqlite
chmod 644 database/testing.sqlite
```

### "Permission already exists"

```bash
# Use firstOrCreate instead of create
Permission::firstOrCreate(['name' => 'api.read', 'guard_name' => 'api']);
```

### "No code coverage driver available"

```bash
# Install PCOV (fastest)
sudo apt-get install php8.3-pcov

# Or Xdebug
sudo apt-get install php8.3-xdebug
```

See `docs/coverage-setup.md` for detailed instructions.

### Tests hang or timeout

```bash
# Increase timeout
php artisan test --timeout=60

# Check for infinite loops
php artisan test --verbose
```

## Additional Resources

- **Coverage Setup**: `docs/coverage-setup.md`
- **Testing Configuration**: `docs/testing-configuration.md`
- **Pest PHP**: https://pestphp.com/
- **Laravel Testing**: https://laravel.com/docs/12.x/testing
- **Spatie Permission**: https://spatie.be/docs/laravel-permission/v6/testing
