<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * ORDINE CORRETTO:
     * 1. UserSeeder - Crea users
     * 2. CustomerSeeder - Crea customers e collega users (many-to-many)
     * 3. ClientOAuthSeeder - Crea client OAuth per users (autenticazione API)
     * 4. SurveySeeder - Crea surveys
     * 5. SurveyCustomerSeeder - Collega surveys a customers (many-to-many)
     */
    public function run(): void
    {
        $this->command->info('');
        $this->command->info('🚀 Seeding completo del database...');
        $this->command->info('═══════════════════════════════════════');
        $this->command->info('');

        // 1. Users
        $this->call(UserSeeder::class);
        $this->command->info('');

        // 2. Customers + User-Customer relations
        $this->call(CustomerSeeder::class);
        $this->command->info('');

        // 3. Client OAuth
        $this->call(ClientOAuthSeeder::class);
        $this->command->info('');

        // 4. Surveys
        $this->call(SurveySeeder::class);
        $this->command->info('');

        // 5. Customer-Survey relations
        $this->call(SurveyCustomerSeeder::class);
        $this->command->info('');

        // Riepilogo finale
        $this->command->info('═══════════════════════════════════════');
        $this->command->info('✅ Seeding completato con successo!');
        $this->command->info('');
        $this->command->info('📊 Entities create:');
        $this->command->info('   👤 Users: '.\App\Models\User::count());
        $this->command->info('   🏢 Customers: '.\App\Models\Customer::count());
        $this->command->info('   🔐 Client OAuth: '.\App\Models\Client::count());
        $this->command->info('   📋 Surveys: '.\App\Models\Survey::count());
        $this->command->info('   📝 Contacts: '.\App\Models\Contact::count());
        $this->command->info('');
        $this->command->info('🔗 Relazioni:');
        $this->command->info('   User ↔ Customer: '.DB::table('customer_user')->count().' collegamenti');
        $this->command->info('   Customer ↔ Survey: '.DB::table('customer_survey')->count().' collegamenti');
        $this->command->info('');
        $this->command->info('🎯 Test con:');
        $this->command->info('   php artisan test');
        $this->command->info('   php artisan serve  # poi esegui extras/create_survey_contacts.php');
        $this->command->info('');
    }
}
