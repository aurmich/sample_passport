<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\Contracts\OAuthenticatable;
use Laravel\Passport\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

final class User extends Authenticatable implements OAuthenticatable
{
    use HasApiTokens;
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory;
    use HasRoles;
    use Notifiable;

    /**
     * The attributes that are mass assignable.
     *
{{ ... }}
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
     *
     * @return MorphMany<Client, $this>
     */
    public function clients(): MorphMany
    {
        return $this->morphMany(Client::class, 'owner');
    }

    /**
     * User belongs to many Customers (many-to-many).
     *
     * @return BelongsToMany<Customer, $this>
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
        if ($this->customers->isEmpty()) {
            return new Collection();
        }

        $customerIds = $this->customers->pluck('id')->toArray();

        return Survey::query()
            ->whereHas('customers', static function ($query) use ($customerIds): void {
                if ($query instanceof \Illuminate\Database\Eloquent\Builder) {
                    $query->whereIn('customers.id', $customerIds);
                }
            })
            ->get();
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
