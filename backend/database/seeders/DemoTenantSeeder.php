<?php

namespace Database\Seeders;

use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\CompanyBranch;
use App\Domains\Tenancy\Models\Plan;
use App\Domains\Tenancy\Models\Subscription;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

/**
 * Seeds a platform super admin plus TWO demo tenants (so cross-tenant isolation
 * is observable). Runs with the super-admin GUC so FORCE-RLS inserts pass.
 */
class DemoTenantSeeder extends Seeder
{
    public function run(): void
    {
        DB::statement("select set_config('app.is_super_admin', 'on', false)");

        try {
            $this->seed();
        } finally {
            DB::statement("select set_config('app.is_super_admin', 'off', false)");
        }
    }

    private function seed(): void
    {
        $plan = Plan::firstOrCreate(
            ['code' => 'growth'],
            ['name' => 'Growth', 'price_per_seat' => 15000, 'min_seats' => 5, 'features' => ['payroll' => true, 'attendance' => true]],
        );

        // Platform Super Admin (no tenant).
        User::updateOrCreate(
            ['email' => 'superadmin@primavision.id'],
            ['tenant_id' => null, 'name' => 'Platform Super Admin', 'password' => Hash::make('password'), 'status' => 'active'],
        );

        $tenants = [
            ['name' => 'RS Prima Vision', 'admin' => 'admin@rsprimavision.id'],
            ['name' => 'PT Nusantara Sejahtera', 'admin' => 'admin@nusantara.id'],
        ];

        foreach ($tenants as $data) {
            $tenant = Tenant::updateOrCreate(['name' => $data['name']], ['status' => 'active']);

            CompanyBranch::updateOrCreate(
                ['tenant_id' => $tenant->id, 'name' => 'Kantor Pusat'],
                ['jkk_risk_group' => 'low', 'province_code' => '31', 'city_code' => '3171'],
            );

            Subscription::updateOrCreate(
                ['tenant_id' => $tenant->id, 'plan_id' => $plan->id],
                ['seats' => 25, 'status' => 'active', 'started_at' => now()->toDateString()],
            );

            (new ProvisionTenantRoles)($tenant->id);

            app(PermissionRegistrar::class)->setPermissionsTeamId($tenant->id);

            $admin = User::updateOrCreate(
                ['email' => $data['admin']],
                ['tenant_id' => $tenant->id, 'name' => 'Company Admin', 'password' => Hash::make('password'), 'status' => 'active'],
            );

            $admin->assignRole('company_admin');
        }
    }
}
