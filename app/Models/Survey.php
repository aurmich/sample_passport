<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Survey Model
 *
 * ARCHITETTURA MANY-TO-MANY:
 * - Survey ↔ Customer (many-to-many via customer_survey pivot)
 * - Survey → Contact (one-to-mfinal any)
 * - Survey → Client (optional, solo per OAuth API)
 *
 * Survey = Questionario/Sondaggio
 * - Un survey può appartenere a molti customers
 * - Un survey ha molti contacts (risposte)
 * - Un survey può avere un client_id (opzionale, per OAuth API)
 */
class Survey extends Model
{
    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'description',
        'client_id',  // ✅ Opzionale - solo per OAuth API
        'status',
    ];

    /**
     * Survey belongs to many Customers (many-to-many).
     *
     * Pivot fields: assigned_at, completed_at, status, timestamps
     *
     * @return BelongsToMany<Customer, $this>
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_survey')
            ->withPivot('assigned_at', 'status', 'completed_at')
            ->withTimestamps();
    }

    /**
     * Survey has many Contacts.
     *
     * @return HasMany<Contact, $this>
     */
    public function contacts(): HasMany
    {
        return $this->hasMany(Contact::class);
    }

    /**
     * Survey belongs to a Client OAuth.
     *
     * NOTA: client_id è opzionale - solo per autenticazione OAuth API
     * Survey può esistere senza Client OAuth
     *
     * @return BelongsTo<Client, $this>
     */
    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }
}
