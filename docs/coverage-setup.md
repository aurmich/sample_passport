# Code Coverage Setup

## Installazione Driver Coverage

Per abilitare il code coverage, è necessario installare un driver. Ecco le opzioni disponibili:

### Opzione 1: Xdebug (Consigliato per Sviluppo)

```bash
# Ubuntu/Debian
sudo apt-get install php8.3-xdebug

# Verifica installazione
php -m | grep xdebug
```

**Configurazione** (`/etc/php/8.3/cli/conf.d/99-xdebug.ini`):
```ini
zend_extension=xdebug.so
xdebug.mode=coverage
```

### Opzione 2: PCOV (Più Veloce)

```bash
# Ubuntu/Debian
sudo apt-get install php8.3-pcov

# Verifica installazione
php -m | grep pcov
```

**Configurazione** (`/etc/php/8.3/cli/conf.d/99-pcov.ini`):
```ini
extension=pcov.so
pcov.enabled=1
pcov.directory=app
```

### Opzione 3: phpdbg (Built-in, Lento)

```bash
# Già incluso con PHP
phpdbg -qrr vendor/bin/phpunit --coverage-html build/coverage
```

## Verifica Installazione

```bash
# Controlla driver disponibili
php --ri xdebug
php --ri pcov

# Test coverage
php artisan test --coverage
```

## Utilizzo

### Con Composer

```bash
# Genera coverage HTML + Text
composer coverage

# Solo coverage console
php artisan test --coverage

# Con soglia minima
php artisan test --coverage --min=80
```

### Report HTML

```bash
# Genera report in build/coverage
composer coverage

# Apri report
open build/coverage/index.html
```

### CI/CD

Per CI/CD, usa Xdebug o PCOV (phpdbg è troppo lento):

```yaml
# GitHub Actions
- name: Setup PHP with Xdebug
  uses: shivammathur/setup-php@v2
  with:
    php-version: '8.3'
    coverage: xdebug

- name: Run Tests with Coverage
  run: composer coverage
```

## Target Coverage

### Goals Progetto

- **Line Coverage**: 100%
- **Branch Coverage**: 95%+
- **Method Coverage**: 100%

### Esclusioni

File esclusi dal coverage (in `phpunit.xml`):
- `app/Providers` - Service providers Laravel
- `database/migrations` - Migrations
- `database/seeders` - Seeders
- `database/factories` - Factories

## Troubleshooting

### "No code coverage driver available"

Installa uno dei driver sopra (Xdebug o PCOV).

### Coverage Troppo Lento

- Usa PCOV invece di Xdebug (10x più veloce)
- Limita i file analizzati in `phpunit.xml`
- Usa `--coverage-filter` per testare specifici file

### Report Non Generato

```bash
# Verifica permessi directory
chmod 755 build
chmod -R 755 build/coverage

# Verifica configurazione phpunit.xml
cat phpunit.xml | grep coverage
```

## Best Practices

1. **Esegui coverage localmente prima di commit**
2. **Usa PCOV per velocità in sviluppo**
3. **Usa Xdebug per debugging**
4. **Monitora coverage in CI/CD**
5. **Mantieni coverage > 90%**
