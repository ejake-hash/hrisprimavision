<?php

namespace Tests\Concerns;

use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;

/** Test helpers for spinning up tenants + role-bearing users. */
trait CreatesTenants
{
    protected function seedPermissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
    }

    protected function newTenant(): Tenant
    {
        $this->asSuperAdmin();

        return Tenant::create(['name' => 'T-'.uniqid(), 'status' => 'active']);
    }

    protected function newUser(Tenant $tenant, string $role): User
    {
        (new ProvisionTenantRoles)($tenant->id);
        $this->forTenant($tenant->id);

        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'User',
            'email' => uniqid().'@test.local',
            'password' => 'password',
            'status' => 'active',
        ]);
        $user->assignRole($role);

        return $user;
    }
}
