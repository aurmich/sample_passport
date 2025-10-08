<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Auth\Access\Authorizable as AuthorizableContract;
use Illuminate\Foundation\Auth\Access\Authorizable;
use Laravel\Passport\Client as BaseClient;
use Spatie\Permission\Traits\HasRoles;

final class Client extends BaseClient implements AuthorizableContract
{
    use Authorizable;
    use HasRoles;

    /**
     * The name of the guard for Spatie Permission.
     * REQUIRED BY Spatie\Permission\Traits\HasRoles - MUST be public.
     *
     * @var string
     */
    public $guard_name = 'api';

    /**
     * Determine if the entity has a given ability.
     *
     * @param  iterable<string>|string  $ability
     * @param  mixed  $arguments
     */
    #[\Override]
    public function can($ability, $arguments = []): bool
    {
        if (is_iterable($ability)) {
            /** @var iterable<string> $ability */
            return $this->hasAnyPermission($ability);
        }

        return $this->checkPermission($ability);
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

    /**
     * Check if client has any of the given permissions.
     *
     * @param  iterable<string>  $permissions
     */
    private function hasAnyPermission(iterable $permissions): bool
    {
        foreach ($permissions as $perm) {
            if ($this->checkPermission($perm)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Check if client has a single permission.
     */
    private function checkPermission(string $permission): bool
    {
        try {
            return $this->hasPermissionTo($permission);
        } catch (\Spatie\Permission\Exceptions\PermissionDoesNotExist) {
            return false;
        }
    }
}
