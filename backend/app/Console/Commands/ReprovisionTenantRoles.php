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
    protected $signature = 'tenants:reprovision-roles {--force : Reset default roles to the catalog, overwriting in-app edits}';

    protected $description = 'Ensure every tenant has the default roles. Without --force, existing roles keep their (possibly edited) permissions; new default roles are created. With --force, default roles are reset to Permissions::ROLES.';

    public function handle(ProvisionTenantRoles $provision): int
    {
        $force = (bool) $this->option('force');
        $tenants = Tenant::query()->get();

        foreach ($tenants as $tenant) {
            $provision($tenant->id, $force);
            $this->line("  reprovisioned tenant #{$tenant->id} — {$tenant->name}".($force ? ' (forced)' : ''));
        }

        $this->info("Done: {$tenants->count()} tenant(s) reprovisioned".($force ? ' with --force.' : '.'));

        return self::SUCCESS;
    }
}
