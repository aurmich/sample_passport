# Code Coverage Setup & 100% Coverage Guide

## 🐄 Installazione PCOV (Super Mucca Mode)

### Step 1: Installa PCOV

```bash
# Esegui lo script di installazione
./install-coverage.sh
```

Oppure manualmente:

```bash
sudo apt-get update
sudo apt-get install -y php8.3-pcov
```

### Step 2: Verifica Installazione

```bash
php -m | grep pcov
```

Se vedi `pcov` nell'output, sei pronto! 🎉

## 📊 Comandi Coverage

```bash
# Report HTML completo (richiede 100% coverage)
composer coverage

# Report testuale in terminale (richiede 100% coverage)
composer coverage:text

# Solo verifica 100% coverage
composer coverage:check
```

Il report HTML sarà generato in `build/coverage/index.html`

## 🎯 Stato Attuale Coverage

### File da Testare

#### ✅ Già Testati (parzialmente)

- `app/Models/User.php` - Test in `tests/Unit/UserModelTest.php`
- `app/Models/Client.php` - Test in `tests/Unit/ClientModelTest.php`
- `routes/api.php` - Test in `tests/Feature/ApiRoutesTest.php` e `PassportPermissionsTest.php`

#### 🔴 Non Testati o Coverage Incompleta

1. **app/Providers/AppServiceProvider.php**
   - Metodi `register()` e `boot()` non testati

2. **app/Http/Controllers/Controller.php**
   - Classe vuota ma potrebbe essere inclusa nel coverage

3. **routes/web.php** - Probabilmente ha solo la route di default

4. **routes/console.php** - Comandi Artisan custom (se presenti)

5. **Closure nelle route API** - Alcune route hanno logica complessa che potrebbe non essere coperta al 100%

## 🚀 Piano per Raggiungere 100% Coverage

### Fase 1: Esegui Coverage Attuale

```bash
# Prima installa PCOV
./install-coverage.sh

# Poi esegui il coverage senza --min per vedere lo stato
php artisan test --coverage-html=build/coverage
```

Apri `build/coverage/index.html` nel browser per vedere esattamente cosa manca.

### Fase 2: Identifica Coverage Mancante

Analizza il report HTML per vedere:
- Quali linee di codice non sono coperte
- Quali metodi non sono testati
- Quali branch condizionali mancano

### Fase 3: Aggiungi Test Mancanti

Basandoti sul report, aggiungi test per:

#### AppServiceProvider Test

```php
// tests/Unit/AppServiceProviderTest.php
test('it registers passport client model', function () {
    // Test che AppServiceProvider configura correttamente Passport
});
```

#### Controller Test

Se ci sono controller con logica, aggiungere test in `tests/Feature/`

#### Route Closures Test

Verificare che TUTTI i path nelle route API siano testati:
- ✅ GET /api/test
- ✅ GET /api/test-client
- ✅ GET /api/ping
- ✅ GET /api/users (con e senza permessi)
- ✅ POST /api/users (con e senza permessi)
- ✅ DELETE /api/users/{id} (con e senza permessi)
- ✅ GET /api/admin/stats (con e senza ruolo)
- ✅ GET /api/permissions/check

### Fase 4: Test Edge Cases

Per raggiungere il 100%, devi testare:
- **Branch coverage**: Tutti i `if/else`, `?:`, operatori logici
- **Exception paths**: Codice che potrebbe lanciare eccezioni
- **Null safety**: Casi dove variabili possono essere null
- **Array/Collection edge cases**: Array vuoti, singoli elementi, multipli

### Fase 5: Verifica 100% Coverage

```bash
composer coverage:check
```

## 🔍 Analisi Coverage Dettagliata

### Possibili Problemi

1. **AppServiceProvider::boot()** - Riga 26 `Passport::useClientModel()` potrebbe non essere coperta
   - **Soluzione**: Test di integrazione che verifica che il Client model custom sia usato

2. **Client::can() con array** - Linee 28-35 potrebbero non essere coperte se non testiamo con array
   - **Soluzione**: Aggiungere test che passa array di permessi

3. **Client::canAny()** - Potrebbero mancare edge cases
   - **Soluzione**: Test con array vuoto, singolo permesso, multipli

4. **Route closures**: Type hints e null coalescing potrebbero non essere al 100%
   - **Soluzione**: Test che verificano comportamento con client null/non null

## 📝 Checklist per 100% Coverage

- [ ] Installa PCOV (`./install-coverage.sh`)
- [ ] Esegui coverage iniziale senza `--min` flag
- [ ] Analizza report HTML in `build/coverage/index.html`
- [ ] Crea test per AppServiceProvider (register + boot)
- [ ] Verifica che tutti i metodi di Client siano testati al 100%
- [ ] Verifica che tutti i metodi di User siano testati al 100%
- [ ] Testa tutte le route API con e senza autenticazione
- [ ] Testa tutti i branch condizionali (if/else, ternary, null coalescing)
- [ ] Testa edge cases (array vuoti, null, stringhe vuote)
- [ ] Esegui `composer coverage:check` per verifica finale
- [ ] Festeggia! 🎉

## 🐛 Troubleshooting

### "No code coverage driver available"

Assicurati che PCOV sia installato:

```bash
php -m | grep pcov
```

Se non vedi output, reinstalla:

```bash
sudo apt-get install -y php8.3-pcov
```

### "Code coverage minimum not reached"

Il coverage è sotto il 100%. Esegui senza `--min` per vedere il report:

```bash
php artisan test --coverage-html=build/coverage
```

Poi apri `build/coverage/index.html` per vedere cosa manca.

### Test Skipped in PassportPermissionsTest

Alcuni test sono marcati come `skipped` perché `Passport::actingAsClient()` non funziona con il middleware di Spatie Permission. Questo è normale e NON impatta il coverage (le linee di codice sono comunque testate in altri modi).

## 📚 Riferimenti

- [Pest PHP Coverage](https://pestphp.com/docs/coverage)
- [PCOV GitHub](https://github.com/krakjoe/pcov)
- [Laravel Testing](https://laravel.com/docs/testing)
