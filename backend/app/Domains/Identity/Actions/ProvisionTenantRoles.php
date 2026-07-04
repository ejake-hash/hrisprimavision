<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Support\Permissions;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the standard tenant-scoped roles (with their permission assignments)
 * for one tenant. Call this whenever a tenant is provisioned.
 */
class ProvisionTenantRoles
{
    public function __invoke(int $tenantId): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($tenantId);
        $registrar->forgetCachedPermissions();

        foreach (Permissions::ROLES as $role => $permissions) {
            $roleModel = Role::findOrCreate($role, 'web');
            $assign = $permissions === ['*'] ? Permissions::ALL : $permissions;
            $roleModel->syncPermissions($assign);
        }
    }
}
