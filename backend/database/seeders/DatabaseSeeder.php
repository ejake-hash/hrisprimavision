<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Global catalogs — platform-wide reference data, safe in every environment.
        $this->call([
            RolePermissionSeeder::class,
            ComplianceReferenceSeeder::class,
            MinimumWageSeeder::class,
        ]);

        // Demo tenants/users/org — local development only.
        if (app()->environment('local')) {
            $this->call(DemoTenantSeeder::class);
            $this->call(DemoEmployeesSeeder::class);
        }
    }
}
