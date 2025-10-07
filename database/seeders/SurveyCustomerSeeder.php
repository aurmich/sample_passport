<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\Survey;
use Illuminate\Database\Seeder;

class SurveyCustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Collega Surveys a Customers (many-to-many).
     */
    public function run(): void
    {
        $this->command->info('📊 Collegamento Surveys a Customers...');

        // Recupera entities
        $surveys = Survey::all();
        $customers = Customer::all();

        if ($surveys->isEmpty() || $customers->isEmpty()) {
            $this->command->error('⚠️  Surveys o Customers non trovati. Esegui SurveySeeder e CustomerSeeder prima!');

            return;
        }

        $acme = Customer::where('code', 'ACME')->first();
        $techCorp = Customer::where('code', 'TECH')->first();
        $startupXyz = Customer::where('code', 'XYZ')->first();

        $customerSatisfaction = Survey::where('name', 'Customer Satisfaction 2025')->first();
        $employeeFeedback = Survey::where('name', 'Employee Feedback Q1')->first();
        $productReview = Survey::where('name', 'Product Launch Survey')->first();

        if ($acme && $techCorp && $startupXyz && $customerSatisfaction && $employeeFeedback && $productReview) {
            // Customer Satisfaction: ACME + Tech Corp (condiviso)
            $acme->surveys()->attach($customerSatisfaction, [
                'assigned_at' => now()->subDays(10),
                'status' => 'active',
            ]);
            $techCorp->surveys()->attach($customerSatisfaction, [
                'assigned_at' => now()->subDays(10),
                'status' => 'active',
            ]);

            // Employee Feedback: Tech Corp + Startup XYZ (condiviso)
            $techCorp->surveys()->attach($employeeFeedback, [
                'assigned_at' => now()->subDays(5),
                'status' => 'active',
            ]);
            $startupXyz->surveys()->attach($employeeFeedback, [
                'assigned_at' => now()->subDays(5),
                'status' => 'active',
            ]);

            // Product Review: solo ACME (esclusivo)
            $acme->surveys()->attach($productReview, [
                'assigned_at' => now()->subDays(3),
                'status' => 'active',
            ]);

            $this->command->info('✅ Surveys collegati ai Customers');
            $this->command->table(
                ['Survey', 'Customers'],
                [
                    [$customerSatisfaction->name, 'ACME Inc, Tech Corp'],
                    [$employeeFeedback->name, 'Tech Corp, Startup XYZ'],
                    [$productReview->name, 'ACME Inc (esclusivo)'],
                ]
            );
        } else {
            $this->command->warn('⚠️  Alcune entità non trovate. Verifica SurveySeeder e CustomerSeeder.');
        }
    }
}
