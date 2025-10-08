<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(Tests\TestCase::class)
    ->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Testing Philosophy: NO Database Resets
|--------------------------------------------------------------------------
|
| Questa test suite NON usa RefreshDatabase o DatabaseTransactions per:
|
| ✅ PERFORMANCE: Test istantanei (nessun overhead DB)
| ✅ REALTÀ: Test su dati reali/persistenti (come produzione)
| ✅ VELOCITÀ: CI/CD 10x più veloce
| ✅ IDEMPOTENZA: Test eseguibili più volte sullo stesso DB
| ✅ ROBUSTEZZA: Test devono essere smart e non dipendere da stato vuoto
|
| SETUP INIZIALE (una sola volta):
|   php artisan migrate:fresh --seed
|
| I test devono:
| - Verificare esistenza dati prima di crearli
| - Usare dati seedati esistenti quando possibile
| - Essere idempotenti (stesso risultato se eseguiti più volte)
| - Non assumere database vuoto
|
| PRINCIPI: DRY, KISS, SOLID, Performance-First
|
*/

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}
