<?php

namespace Tests\Feature\Employee;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class EmployeeCustomFieldsTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
    }

    public function test_create_with_fingerprint_custom_fields_and_pkwtt(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->postJson('/api/v1/employees', [
            'employee_number' => '011225091',
            'fingerprint_id' => 'FP-42',
            'full_name' => 'Adelina Br Sinaga',
            'join_date' => '2025-12-26',
            'employment_status' => 'pkwtt', // was rejected by the old fixed enum
            'custom_fields' => ['bidang' => 'Pelayanan Medik', 'agama' => 'Kristen'],
        ])
            ->assertStatus(201)
            ->assertJsonPath('data.fingerprint_id', 'FP-42')
            ->assertJsonPath('data.employment_status', 'pkwtt')
            ->assertJsonPath('data.custom_fields.bidang', 'Pelayanan Medik');

        $this->forTenant($this->tenant->id);
        $employee = Employee::where('employee_number', '011225091')->firstOrFail();
        $this->assertSame('FP-42', $employee->fingerprint_id);
        $this->assertSame('Kristen', $employee->custom_fields['agama']); // jsonb round-trip
    }

    public function test_fingerprint_id_is_unique_per_tenant(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->postJson('/api/v1/employees', [
            'employee_number' => 'EMP-A', 'full_name' => 'A', 'join_date' => '2025-01-01', 'fingerprint_id' => 'DUP-1',
        ])->assertStatus(201);

        $this->postJson('/api/v1/employees', [
            'employee_number' => 'EMP-B', 'full_name' => 'B', 'join_date' => '2025-01-01', 'fingerprint_id' => 'DUP-1',
        ])->assertStatus(422)->assertJsonValidationErrors('fingerprint_id');
    }

    public function test_unknown_employment_status_is_rejected(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->postJson('/api/v1/employees', [
            'employee_number' => 'EMP-C', 'full_name' => 'C', 'join_date' => '2025-01-01', 'employment_status' => 'bogus',
        ])->assertStatus(422)->assertJsonValidationErrors('employment_status');
    }
}
