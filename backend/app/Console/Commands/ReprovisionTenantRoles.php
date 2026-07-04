<?php

namespace App\Console\Commands;

use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Console\Command;

/**
 * Re-syncs each tenant's role→permission grants. Run after changing the
 * permission catalog (Permissions::ALL / ROLES) so new perms reach existing tenants.
 */
class ReprovisionTenantRoles extends Command
{
    protected $signature = 'tenants:reprovision-roles';

    protected $description = 'Re-sync role→permission grants for every tenant (run after changing the permission catalog).';

    public function handle(ProvisionTenantRoles $provision): int
    {
        $tenants = Tenant::query()->get();

        foreach ($tenants as $tenant) {
            $provision($tenant->id);
            $this->line("  reprovisioned tenant #{$tenant->id} — {$tenant->name}");
        }

        $this->info("Done: {$tenants->count()} tenant(s) reprovisioned.");

        return self::SUCCESS;
    }
}
