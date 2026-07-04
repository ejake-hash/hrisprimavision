<?php

namespace Database\Seeders;

use App\Domains\Identity\Support\Permissions;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds the GLOBAL permission catalog (permissions are not team-scoped).
 * Tenant roles are created per-tenant by ProvisionTenantRoles.
 */
class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (Permissions::ALL as $permission) {
            Permission::findOrCreate($permission, 'web');
        }
    }
}
