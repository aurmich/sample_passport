<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Survey;
use Illuminate\Database\Seeder;

class SurveySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Crea Surveys (senza Client OAuth - non necessario).
     * Surveys verranno collegati ai Customers da SurveyCustomerSeeder.
     */
    public function run(): void
    {
        $this->command->info('📋 Creazione Surveys...');

        $surveys = [
            [
                'name' => 'Customer Satisfaction 2025',
                'description' => 'Survey soddisfazione clienti per il primo trimestre 2025',
                'status' => 'active',
            ],
            [
                'name' => 'Employee Feedback Q1',
                'description' => 'Raccolta feedback dipendenti - Primo Trimestre',
                'status' => 'active',
            ],
            [
                'name' => 'Product Launch Survey',
                'description' => 'Survey per il lancio del nuovo prodotto',
                'status' => 'draft',
            ],
            [
                'name' => 'Market Research 2025',
                'description' => 'Ricerca di mercato settore tech',
                'status' => 'active',
            ],
        ];

        foreach ($surveys as $surveyData) {
            Survey::create($surveyData);
        }

        $this->command->info('✅ '.count($surveys).' Surveys creati');
        $this->command->table(
            ['Name', 'Status'],
            collect($surveys)->map(fn ($s) => [$s['name'], $s['status']])->toArray()
        );
    }
}
