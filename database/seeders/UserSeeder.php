<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Crea users di test per l'architettura Customer.
     */
    public function run(): void
    {
        $this->command->info('👤 Creazione Users...');

        $users = [
            [
                'name' => 'Mario Rossi',
                'email' => 'mario@example.com',
                'password' => bcrypt('password'),
            ],
            [
                'name' => 'Luigi Verdi',
                'email' => 'luigi@example.com',
                'password' => bcrypt('password'),
            ],
            [
                'name' => 'Anna Bianchi',
                'email' => 'anna@example.com',
                'password' => bcrypt('password'),
            ],
            [
                'name' => 'Paolo Neri',
                'email' => 'paolo@example.com',
                'password' => bcrypt('password'),
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }

        $this->command->info('✅ '.count($users).' Users creati');
        $this->command->table(
            ['Name', 'Email'],
            collect($users)->map(fn ($u) => [$u['name'], $u['email']])->toArray()
        );
    }
}
