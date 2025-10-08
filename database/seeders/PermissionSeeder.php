<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Seed permissions and roles for Passport clients.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Create permissions for API access
        Permission::create([
            'name' => 'api.read',
            'guard_name' => 'api',
        ]);
        Permission::create([
            'name' => 'api.write',
            'guard_name' => 'api',
        ]);
        Permission::create([
            'name' => 'api.delete',
            'guard_name' => 'api',
        ]);

        // Create specific permissions
        Permission::create([
            'name' => 'users.view',
            'guard_name' => 'api',
        ]);
        Permission::create([
            'name' => 'users.create',
            'guard_name' => 'api',
        ]);
        Permission::create([
            'name' => 'users.delete',
            'guard_name' => 'api',
        ]);

        // Create roles
        $adminRole = Role::create([
            'name' => 'admin-client',
            'guard_name' => 'api',
        ]);
        $writerRole = Role::create([
            'name' => 'writer-client',
            'guard_name' => 'api',
        ]);
        $readerRole = Role::create([
            'name' => 'reader-client',
            'guard_name' => 'api',
        ]);

        // Assign permissions to roles
        $adminRole->givePermissionTo([
            'api.read',
            'api.write',
            'api.delete',
            'users.view',
            'users.create',
            'users.delete',
        ]);

        $writerRole->givePermissionTo([
            'api.read',
            'api.write',
            'users.view',
            'users.create',
        ]);

        $readerRole->givePermissionTo([
            'api.read',
            'users.view',
        ]);

        $this->command->info('✅ Permissions and roles created successfully!');
        $this->command->info('Roles: admin-client, writer-client, reader-client');
        $this->command->info('Permissions: api.read, api.write, api.delete, users.view, users.create, users.delete');
    }
}
