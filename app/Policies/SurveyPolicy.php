<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Survey;
use App\Models\User;

/**
 * SurveyPolicy
 *
 * ARCHITETTURA MANY-TO-MANY:
 * User ↔ Customer ↔ Survey
 *
 * Authorization:
 * - User ha accesso al Survey se appartiene a un Customer che ha quel Survey
 * - Verifica: User e Survey devono avere almeno final 1 Customer in comune
 * - Many-to-many: User può avere N customers, Survey può avere N customers
 */
class SurveyPolicy
{
    /**
     * Determine if the user can update the survey.
     *
     * User può aggiornare il Survey se:
     * - User appartiene ad almeno 1 Customer
     * - Survey è assegnato ad almeno 1 Customer
     * - User e Survey hanno almeno 1 Customer in comune
     */
    public function update(?User $user, Survey $survey): bool
    {
        if (! $user instanceof \App\Models\User) {
            return false;
        }

        // ✅ Verifica tramite Customer (many-to-many):
        // User e Survey hanno almeno 1 Customer in comune?
        $userCustomers = $user->customers->pluck('id');
        $surveyCustomers = $survey->customers->pluck('id');

        return $userCustomers->intersect($surveyCustomers)->isNotEmpty();
    }

    /**
     * Determine if the user can create contacts for the survey.
     *
     * User può creare contatti se ha accesso al Survey tramite Customer.
     * Stessa logica della verifica update.
     */
    public function createContacts(?User $user, Survey $survey): bool
    {
        return $this->update($user, $survey);
    }
}
