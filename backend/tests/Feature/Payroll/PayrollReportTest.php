<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Models\Tenant;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PayrollReportTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    private int $runId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->seed(ComplianceReferenceSeeder::class);
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);

        $e = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => 'TK-1', 'jkk_risk_group' => 'II']);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $e->id, 'salary_component_id' => $c->id, 'amount' => 10_000_000, 'effective_date' => '2026-01-01',
        ]);

        $this->runId = app(PayrollRunService::class)->calculate(2026, 7)->id;
    }

    public function test_sipp_recap_reflects_bpjs_contributions(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $this->getJson("/api/v1/payroll/runs/{$this->runId}/reports/sipp")
            ->assertOk()
            ->assertJsonPath('data.0.upah', 10_000_000)
            ->assertJsonPath('data.0.jht_employee', 200_000)   // 2% × 10jt
            ->assertJsonPath('data.0.jp_employee', 100_000)    // 1% × 10jt
            ->assertJsonPath('data.0.jkk', 54_000)             // class II 0,54%
            ->assertJsonPath('data.0.jkm', 30_000)             // 0,3%
            ->assertJsonPath('data.0.total_employee', 300_000);
    }

    public function test_pph21_recap_matches_payslip(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'finance'));

        $this->getJson("/api/v1/payroll/runs/{$this->runId}/reports/pph21")
            ->assertOk()
            ->assertJsonPath('data.0.ptkp_status', 'K/0')
            ->assertJsonPath('data.0.ter_category', 'A')
            ->assertJsonPath('data.0.bruto', 10_084_000); // 10jt + JKK 54k + JKM 30k
    }

    public function test_csv_export(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $response = $this->get("/api/v1/payroll/runs/{$this->runId}/reports/pph21?format=csv");
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('content-type'));
        $this->assertStringContainsString('employee_number;full_name', $response->getContent());
    }

    public function test_employee_role_cannot_access_reports(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));

        $this->getJson("/api/v1/payroll/runs/{$this->runId}/reports/sipp")->assertStatus(403);
        $this->getJson("/api/v1/payroll/runs/{$this->runId}/reports/pph21")->assertStatus(403);
    }
}
