<?php

namespace Database\Seeders;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\JobLevel;
use App\Domains\Core\Models\Position;
use App\Domains\Tenancy\Context\TenantContext;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds a realistic org tree (director → division → section → unit → staff) for
 * the first demo tenant, so the approval resolver and org-scope tests have data.
 */
class DemoEmployeesSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = Tenant::where('name', 'RS Prima Vision')->first();

        if (! $tenant) {
            return;
        }

        // Both isolation layers point at this tenant: app auto-fill + RLS GUC.
        app(TenantContext::class)->set($tenant->id, false);
        DB::statement("select set_config('app.is_super_admin', 'off', false)");
        DB::statement('select set_config(?, ?, false)', ['app.tenant_id', (string) $tenant->id]);

        try {
            if (Employee::query()->exists()) {
                return;   // already seeded for this tenant
            }
            $this->seedOrg();
        } finally {
            app(TenantContext::class)->clear();
            DB::statement("select set_config('app.tenant_id', '', false)");
        }
    }

    private function seedOrg(): void
    {
        $levels = [
            'director' => JobLevel::create(['name' => 'Direktur', 'rank' => 5, 'approval_role' => 'director']),
            'division_head' => JobLevel::create(['name' => 'Kepala Bidang', 'rank' => 4, 'approval_role' => 'division_head']),
            'section_head' => JobLevel::create(['name' => 'Kepala Bagian', 'rank' => 3, 'approval_role' => 'section_head']),
            'unit_head' => JobLevel::create(['name' => 'Kepala Unit', 'rank' => 2, 'approval_role' => 'unit_head']),
            'staff' => JobLevel::create(['name' => 'Staf', 'rank' => 1]),
        ];

        $dept = Department::create(['name' => 'Umum & SDM', 'code' => 'HR']);

        $make = function (string $name, JobLevel $level, ?Employee $manager) use ($dept): Employee {
            $position = Position::create([
                'title' => $level->name,
                'department_id' => $dept->id,
                'job_level_id' => $level->id,
            ]);

            return Employee::factory()->create([
                'full_name' => $name,
                'department_id' => $dept->id,
                'position_id' => $position->id,
                'manager_id' => $manager?->id,
            ]);
        };

        $director = $make('Andi Direktur', $levels['director'], null);
        $division = $make('Budi Kepala Bidang', $levels['division_head'], $director);
        $section = $make('Citra Kepala Bagian', $levels['section_head'], $division);
        $unit = $make('Dewi Kepala Unit', $levels['unit_head'], $section);
        $make('Eka Staf', $levels['staff'], $unit);
        $make('Fajar Staf', $levels['staff'], $unit);
    }
}
