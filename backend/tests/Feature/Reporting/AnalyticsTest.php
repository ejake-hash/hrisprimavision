<?php

namespace Tests\Feature\Reporting;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AnalyticsTest extends TestCase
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

    public function test_headcount_counts_active_and_breakdowns(): void
    {
        Employee::factory()->count(3)->create(['status' => 'active', 'gender' => 'M', 'employment_status' => 'permanent']);
        Employee::factory()->count(2)->create(['status' => 'active', 'gender' => 'F', 'employment_status' => 'contract']);
        Employee::factory()->create(['status' => 'inactive']); // excluded from active

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin')); // has report.view
        $data = $this->getJson('/api/v1/reporting/headcount')->assertOk()->json('data');

        $this->assertSame(5, $data['total_active']);
        $gender = collect($data['by_gender'])->pluck('count', 'label');
        $this->assertSame(3, $gender['M']);
        $this->assertSame(2, $gender['F']);
    }

    public function test_employee_export_returns_csv(): void
    {
        Employee::factory()->create(['employee_number' => 'EMP-001', 'full_name' => 'Budi']);

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin')); // has report.export
        $res = $this->get('/api/v1/reporting/employees/export?format=csv');

        $res->assertOk();
        $this->assertStringContainsString('text/csv', $res->headers->get('Content-Type'));
        $this->assertStringContainsString('EMP-001', $res->getContent());
        $this->assertStringContainsString('Budi', $res->getContent());
    }

    public function test_headcount_denied_without_report_permission(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee')); // no report.view
        $this->getJson('/api/v1/reporting/headcount')->assertForbidden();
    }

    public function test_headcount_isolated_across_tenants(): void
    {
        Employee::factory()->count(4)->create(['status' => 'active']);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $data = $this->getJson('/api/v1/reporting/headcount')->assertOk()->json('data');

        $this->assertSame(0, $data['total_active']); // tenant B sees none of tenant A's employees
    }
}
