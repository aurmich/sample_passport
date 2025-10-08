<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClientOAuthSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Crea Client OAuth per gli users (autenticazione API).
     */
    public function run(): void
    {
        $this->command->info('🔐 Creazione Client OAuth...');

        $mario = User::where('email', 'mario@example.com')->first();
        $luigi = User::where('email', 'luigi@example.com')->first();

        if ($mario === null || $luigi === null) {
            $this->command->error('⚠️  Users non trovati. Esegui UserSeeder prima!');

            return;
        }

        // Client per Mario (per testing con extras/create_survey_contacts.php)
        $marioSecret = Str::random(40);
        $marioClient = $mario->clients()->create([
            'name' => 'Mario API Client',
            'secret' => $marioSecret,
            'redirect_uris' => [],
            'grant_types' => ['client_credentials'],
            'revoked' => false,
        ]);

        // Client per Luigi
        $luigiSecret = Str::random(40);
        $luigiClient = $luigi->clients()->create([
            'name' => 'Luigi API Client',
            'secret' => $luigiSecret,
            'redirect_uris' => [],
            'grant_types' => ['client_credentials'],
            'revoked' => false,
        ]);

        $this->command->info('✅ 2 Client OAuth creati');
        $this->command->table(
            ['Client Name', 'Owner'],
            [
                [$marioClient->name, $mario->name],
                [$luigiClient->name, $luigi->name],
            ]
        );
        
        $this->command->info('');
        $this->command->warn('💡 Per usare lo script extras/:');
        $this->command->info("   Client ID: {$marioClient->id}");
        $this->command->info("   Client Secret (plain): {$marioSecret}");

        // Salva le credenziali in un file per riferimento
        $credentialsFile = base_path('extras/.oauth-credentials');
        $credentialsContent = "# OAuth Client Credentials (generato da ClientOAuthSeeder)\n";
        $credentialsContent .= "# Owner: Mario Rossi (mario@example.com)\n";
        $credentialsContent .= "CLIENT_ID={$marioClient->id}\n";
        $credentialsContent .= "CLIENT_SECRET={$marioSecret}\n";
        $credentialsContent .= "BASE_URL=http://127.0.0.1:8000\n";
        file_put_contents($credentialsFile, $credentialsContent);
        $this->command->info("   📝 Credenziali salvate in: extras/.oauth-credentials");
    }
}
