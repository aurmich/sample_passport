<?php

declare(strict_types=1);

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * User possiede molti Clients OAuth (per autenticazione API).
     */
    public function clients(): MorphMany
    {
        return $this->morphMany(Client::class, 'owner');
    }

    /**
     * User belongs to many Customers (many-to-many).
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class, 'customer_user')
            ->withPivot('role')
            ->withTimestamps();
    }

    /**
     * User può accedere ai Surveys tramite i suoi Customers.
     *
     * RELAZIONE TRANSITIVA: User → Customers → Surveys
     * User accede ai surveys dei customers a cui appartiene
     *
     * @return Collection<int, Survey>
     */
    public function surveys(): Collection
    {
        return Survey::whereHas('customers', function ($query): void {
            $query->whereIn('customers.id', $this->customers->pluck('id'));
        })->get();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
