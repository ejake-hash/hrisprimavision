<?php

namespace Tests\Feature\Core;

use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class OrgMasterTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
    }

    public function test_hr_admin_can_build_org_structure(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $branchId = $this->postJson('/api/v1/org/branches', ['name' => 'Kantor Pusat'])
            ->assertStatus(201)->json('data.id');

        $levelId = $this->postJson('/api/v1/org/job-levels', ['name' => 'Staff', 'rank' => 1])
            ->assertStatus(201)->json('data.id');

        $deptId = $this->postJson('/api/v1/org/departments', [
            'code' => 'HRD', 'name' => 'Sumber Daya Manusia', 'branch_id' => $branchId,
        ])->assertStatus(201)->json('data.id');

        $this->postJson('/api/v1/org/units', [
            'code' => 'REKRUT', 'name' => 'Rekrutmen', 'department_id' => $deptId,
        ])->assertStatus(201)->assertJsonPath('data.department_id', $deptId);

        $this->postJson('/api/v1/org/positions', [
            'title' => 'Staff HR', 'department_id' => $deptId, 'job_level_id' => $levelId,
        ])->assertStatus(201)->assertJsonPath('data.title', 'Staff HR');

        $this->getJson('/api/v1/org/departments')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/org/units')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/org/positions')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_unit_code_is_unique_per_tenant(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->postJson('/api/v1/org/units', ['code' => 'POLI', 'name' => 'Poliklinik'])->assertStatus(201);
        $this->postJson('/api/v1/org/units', ['code' => 'POLI', 'name' => 'Duplikat'])->assertStatus(422);
    }

    public function test_department_code_is_unique_per_tenant(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->postJson('/api/v1/org/departments', ['code' => 'FIN', 'name' => 'Keuangan'])->assertStatus(201);
        $this->postJson('/api/v1/org/departments', ['code' => 'FIN', 'name' => 'Duplikat'])->assertStatus(422);
    }

    public function test_department_in_use_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $deptId = $this->postJson('/api/v1/org/departments', ['code' => 'OPS', 'name' => 'Operasional'])->json('data.id');

        $this->forTenant($this->tenant->id);
        Employee::create(['employee_number' => 'E-1', 'full_name' => 'Andi', 'join_date' => '2026-01-01', 'department_id' => $deptId]);

        $this->deleteJson("/api/v1/org/departments/{$deptId}")->assertStatus(422);
    }

    public function test_manager_can_read_but_not_write(): void
    {
        // manager has employee.view (read) but NOT master.manage (write).
        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));
        $this->getJson('/api/v1/org/departments')->assertOk();
        $this->postJson('/api/v1/org/departments', ['code' => 'X', 'name' => 'X'])->assertForbidden();
    }

    public function test_plain_employee_cannot_read_org_master(): void
    {
        // employee has neither employee.view nor master.manage.
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->getJson('/api/v1/org/departments')->assertForbidden();
        $this->postJson('/api/v1/org/branches', ['name' => 'X'])->assertForbidden();
    }

    public function test_org_master_is_isolated_across_tenants(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $deptId = $this->postJson('/api/v1/org/departments', ['code' => 'AAA', 'name' => 'A'])->json('data.id');

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        // RLS + BelongsToTenant global scope → tenant B cannot resolve tenant A's department.
        $this->putJson("/api/v1/org/departments/{$deptId}", ['code' => 'AAA', 'name' => 'Hijack'])->assertNotFound();

        $this->forTenant($this->tenant->id); // re-establish tenant A context for the RLS-scoped assertion
        $this->assertDatabaseHas('departments', ['id' => $deptId, 'name' => 'A']);
    }
}
