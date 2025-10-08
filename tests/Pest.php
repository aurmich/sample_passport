<?php

declare(strict_types=1);

pest()->extend(Tests\DuskTestCase::class)
//  ->use(Illuminate\Foundation\Testing\DatabaseMigrations::class)
    ->in('Browser');

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
|*/

pest()->extend(Tests\TestCase::class)
    ->in('Feature', 'Unit');

/*
|--------------------------------------------------------------------------
| Testing Philosophy: Approccio Ibrido (Performance + Isolamento)
|--------------------------------------------------------------------------
|
| ⚡ FILOSOFIA: Preferire dati persistenti, ma DatabaseTransactions dove utile
|
| 📊 APPROCCIO IBRIDO:
|    ✅ Unit Tests: NO transactions (veloci, dati persistenti)
|    ✅ Feature Tests READ-ONLY: NO transactions (usano seeders)
|    ⚠️  Feature Tests che CREANO molti dati: DatabaseTransactions
|
| QUANDO USARE DatabaseTransactions:
|    - Test che creano molti dati temporanei (User, Client, Customer, etc.)
|    - Test che modificano stato condiviso
|    - Test Feature complessi con setup pesante
|
| QUANDO NON USARE:
|    - Unit tests semplici
|    - Test read-only
|    - Test che usano fake()->unique() + firstOrCreate()
|
| SETUP INIZIALE (1 volta):
|    php artisan migrate:fresh --seed
|
| PERFORMANCE: ~20-30s per 85 test (bilanciamento performance/isolamento)
|
| Vedi: docs/DATABASE-TRANSACTIONS-HYBRID.md per strategia completa
|
|*/

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
|*/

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
|*/

function something()
{
    // ..
}
