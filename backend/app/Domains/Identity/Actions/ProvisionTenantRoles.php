<?php

namespace App\Domains\Identity\Actions;

use App\Domains\Identity\Support\Permissions;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the standard tenant-scoped roles for one tenant. Permissions::ROLES are the
 * DEFAULTS applied when a role is first created. Existing roles are NOT re-synced (so
 * per-tenant edits made via the Role module survive), unless $force is passed — which
 * resets every default role back to the catalog. Custom roles are always left untouched.
 */
class ProvisionTenantRoles
{
    public function __invoke(int $tenantId, bool $force = false): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($tenantId);
        $registrar->forgetCachedPermissions();

        foreach (Permissions::ROLES as $role => $permissions) {
            $roleModel = Role::findOrCreate($role, 'web');

            if ($roleModel->wasRecentlyCreated || $force) {
                $assign = $permissions === ['*'] ? Permissions::ALL : $permissions;
                $roleModel->syncPermissions($assign);
            }
        }
    }
}
