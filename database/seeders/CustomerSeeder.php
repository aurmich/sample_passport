<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Crea Customers e collega Users (many-to-many con ruoli).
     */
    public function run(): void
    {
        $this->command->info('🏢 Creazione Customers e relazioni...');

        // 1. Recupera Users (creati da UserSeeder)
        $mario = User::where('email', 'mario@example.com')->first();
        $luigi = User::where('email', 'luigi@example.com')->first();
        $anna = User::where('email', 'anna@example.com')->first();
        $paolo = User::where('email', 'paolo@example.com')->first();

        if ($mario === null || $luigi === null || $anna === null) {
            $this->command->error('⚠️  Users non trovati. Esegui UserSeeder prima!');

            return;
        }

        // 2. Crea Customers
        $acme = Customer::create([
            'name' => 'ACME Inc',
            'code' => 'ACME',
            'vat_number' => 'IT12345678901',
            'email' => 'info@acme.com',
            'status' => 'active',
        ]);

        $techCorp = Customer::create([
            'name' => 'Tech Corp',
            'code' => 'TECH',
            'vat_number' => 'IT98765432109',
            'email' => 'info@techcorp.com',
            'status' => 'active',
        ]);

        $startupXyz = Customer::create([
            'name' => 'Startup XYZ',
            'code' => 'XYZ',
            'email' => 'hello@startupxyz.com',
            'status' => 'active',
        ]);

        $this->command->info('✅ 3 Customers creati');

        // 3. Collega Users a Customers (many-to-many con ruoli)
        // Mario: admin di ACME, member di Tech Corp
        $acme->users()->attach($mario, [
            'role' => 'admin',
        ]);
        $techCorp->users()->attach($mario, [
            'role' => 'member',
        ]);

        // Luigi: manager di Tech Corp, member di Startup XYZ
        $techCorp->users()->attach($luigi, [
            'role' => 'manager',
        ]);
        $startupXyz->users()->attach($luigi, [
            'role' => 'member',
        ]);

        // Anna: admin di Startup XYZ
        $startupXyz->users()->attach($anna, [
            'role' => 'admin',
        ]);

        // Paolo: viewer di ACME
        if ($paolo) {
            $acme->users()->attach($paolo, [
                'role' => 'viewer',
            ]);
        }

        $this->command->info('✅ Users collegati ai Customers con ruoli');

        // 4. Riepilogo
        $this->command->table(
            ['Customer', 'Users (role)'],
            [
                [$acme->name, 'Mario (admin), Paolo (viewer)'],
                [$techCorp->name, 'Mario (member), Luigi (manager)'],
                [$startupXyz->name, 'Luigi (member), Anna (admin)'],
            ]
        );
    }
}
