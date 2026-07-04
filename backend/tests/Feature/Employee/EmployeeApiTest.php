<?php

namespace Tests\Feature\Employee;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class EmployeeApiTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
    }

    public function test_admin_can_create_and_list_employees(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->postJson('/api/v1/employees', [
            'employee_number' => 'EMP-001',
            'full_name' => 'New Hire',
            'nik' => '3201010101010001',
            'join_date' => '2024-01-01',
        ])->assertStatus(201)->assertJsonPath('data.full_name', 'New Hire');

        $this->getJson('/api/v1/employees')
            ->assertOk()
            ->assertJsonPath('data.0.employee_number', 'EMP-001');
    }

    public function test_manager_cannot_create_employee(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));

        $this->postJson('/api/v1/employees', [
            'employee_number' => 'EMP-002',
            'full_name' => 'X',
            'join_date' => '2024-01-01',
        ])->assertStatus(403);
    }

    public function test_manager_cannot_see_sensitive_nik(): void
    {
        $this->forTenant($this->tenant->id);
        $employee = Employee::factory()->create(['nik' => '3201010101010002']);

        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));

        $this->getJson('/api/v1/employees/'.$employee->id)
            ->assertOk()
            ->assertJsonMissingPath('data.nik');
    }

    public function test_cannot_access_other_tenants_employee(): void
    {
        $this->forTenant($this->tenant->id);
        $employeeA = Employee::factory()->create();

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'company_admin'));

        $this->getJson('/api/v1/employees/'.$employeeA->id)->assertStatus(404);
    }
}
