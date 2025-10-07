<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Laravel\Passport\Client as BaseClient;
use Spatie\Permission\Traits\HasRoles;

class Client extends BaseClient implements AuthorizableContract
{
    use Authorizable;
    use HasRoles;

    /** @var string */
    public $guard_name = 'api';

    /**
     * Determine if the entity has a given ability.
     *
     * @param  iterable<string>|string  $ability
     * @param  array<mixed>  $arguments
     */
    #[\Override]
    public function can($ability, $arguments = []): bool
    {
        if (is_iterable($ability)) {
            foreach ($ability as $perm) {
                try {
                    if ($this->hasPermissionTo($perm)) {
                        return true;
                    }
                } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
                    continue;
                }
            }

            return false;
        }

        try {
            return $this->hasPermissionTo($ability);
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist $e) {
            return false;
        }
    }

    /**
     * Determine if the entity does not have a given ability.
     *
     * @param  iterable<string>|string  $ability
     * @param  array<mixed>  $arguments
     */
    public function cant($ability, $arguments = []): bool
    {
        return ! $this->can($ability);
    }

    /**
     * Determine if the entity does not have a given ability.
     *
     * @param  iterable<string>|string  $ability
     * @param  array<mixed>  $arguments
     */
    public function cannot($ability, $arguments = []): bool
    {
        return $this->cant($ability);
    }

    /**
     * Determine if the entity has any of the given abilities.
     *
     * @param  iterable<string>  $abilities
     * @param  array<mixed>  $arguments
     */
    public function canAny($abilities, $arguments = []): bool
    {
        foreach ((array) $abilities as $ability) {
            if ($this->can($ability)) {
                return true;
            }
        }

        return false;
    }
}
