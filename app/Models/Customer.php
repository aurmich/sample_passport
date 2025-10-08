<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Customer Model
 *
 * ARCHITETTURA MANY-TO-MANY:
 * - Customer ↔ User (pivot: customer_user con role)
 * - Customer ↔ Survey (pivot: customer_survey con metadatafinal )
 *
 * Customer = Azienda/Organizzazione/Cliente
 * - Un customer ha molti users (dipendenti, membri)
 * - Un customer ha molti surveys (questionari)
 */
class Customer extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'vat_number',
        'email',
        'phone',
        'address',
        'city',
        'country',
        'status',
    ];

    /**
     * Customer belongs to many Users (many-to-many).
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'customer_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * Customer belongs to many Surveys (many-to-many).
     */
    public function surveys(): BelongsToMany
    {
        return $this->belongsToMany(Survey::class, 'customer_survey')
            ->withPivot('assigned_at', 'status', 'completed_at')
            ->withTimestamps();
    }

    /**
     * Get all contacts from all surveys of this customer.
     *
     * @return \Illuminate\Database\Eloquent\Builder<Contact>
     */
    public function contacts(): \Illuminate\Database\Eloquent\Builder
    {
        /** @var \Illuminate\Support\Collection<int, int> $surveyIds */
        $surveyIds = $this->surveys()->pluck('surveys.id');

        return Contact::whereIn('survey_id', $surveyIds);
    }
}
