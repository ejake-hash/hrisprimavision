<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PayrollApiTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'sync']); // run the calculation job inline
        $this->seedPermissions();
        $this->seed(ComplianceReferenceSeeder::class);
        $this->tenant = $this->newTenant();
    }

    private function makeComponent(string $code, string $type, bool $taxable, bool $bpjsBase): int
    {
        return $this->postJson('/api/v1/payroll/salary-components', [
            'code' => $code, 'name' => $code, 'type' => $type,
            'taxable' => $taxable, 'is_bpjs_base' => $bpjsBase,
        ])->assertStatus(201)->json('data.id');
    }

    public function test_full_payroll_flow_from_api(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->forTenant($this->tenant->id);
        $employee = Employee::factory()->create([
            'ptkp_status' => 'K/0', 'bpjs_tk_number' => 'TK-1', 'jkk_risk_group' => 'II',
            'bpjs_kesehatan_number' => null, 'status' => 'active',
        ]);

        $basic = $this->makeComponent('BASIC', 'earning', taxable: true, bpjsBase: true);
        $tunj = $this->makeComponent('TUNJ', 'earning', taxable: true, bpjsBase: false);

        foreach ([[$basic, 10_000_000], [$tunj, 20_000_000]] as [$cid, $amount]) {
            $this->postJson("/api/v1/payroll/employees/{$employee->id}/salary", [
                'salary_component_id' => $cid, 'amount' => $amount, 'effective_date' => '2026-01-01',
            ])->assertStatus(201);
        }

        $runId = $this->postJson('/api/v1/payroll/runs', [
            'period_year' => 2026, 'period_month' => 7,
        ])->assertStatus(201)->json('data.id');

        $this->postJson("/api/v1/payroll/runs/{$runId}/calculate")
            ->assertStatus(202)
            ->assertJsonPath('data.status', 'calculated')
            ->assertJsonPath('data.employee_count', 1)
            ->assertJsonPath('data.totals.pph21', '3910920.00');

        $this->getJson("/api/v1/payroll/runs/{$runId}/payslips")
            ->assertOk()
            ->assertJsonPath('data.0.pph21', '3910920.00')
            ->assertJsonPath('data.0.net', '25789080.00');
    }

    public function test_payslip_pdf_download(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->forTenant($this->tenant->id);
        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => 'TK-1', 'status' => 'active']);
        $basic = $this->makeComponent('BASIC', 'earning', taxable: true, bpjsBase: true);
        $this->postJson("/api/v1/payroll/employees/{$employee->id}/salary", [
            'salary_component_id' => $basic, 'amount' => 12_000_000, 'effective_date' => '2026-01-01',
        ])->assertStatus(201);

        $runId = $this->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 7])->json('data.id');
        $this->postJson("/api/v1/payroll/runs/{$runId}/calculate")->assertStatus(202);

        $payslipId = $this->getJson("/api/v1/payroll/runs/{$runId}/payslips")->json('data.0.id');

        $response = $this->get("/api/v1/payroll/payslips/{$payslipId}/pdf");
        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $response->getContent());
    }

    public function test_employee_role_cannot_configure_or_run_payroll(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));

        $this->postJson('/api/v1/payroll/salary-components', [
            'code' => 'X', 'name' => 'X', 'type' => 'earning',
        ])->assertStatus(403);

        $this->postJson('/api/v1/payroll/runs', [
            'period_year' => 2026, 'period_month' => 7,
        ])->assertStatus(403);
    }

    public function test_multi_step_approval_chain(): void
    {
        // Prepare a calculated run as admin — this seeds the HR→Finance→Owner chain.
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));
        $runId = $this->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 8])->json('data.id');
        $this->postJson("/api/v1/payroll/runs/{$runId}/calculate")->assertStatus(202);

        $steps = $this->getJson("/api/v1/payroll/runs/{$runId}/approvals")->assertOk()->json('data');
        $this->assertCount(3, $steps);
        $this->assertSame(['HR', 'Finance', 'Owner'], array_column($steps, 'stage'));

        // Finance cannot jump to their step before HR approves (sequential gate → 422).
        Sanctum::actingAs($this->newUser($this->tenant, 'finance'));
        $financeStep = collect($steps)->firstWhere('stage', 'Finance');
        $this->postJson("/api/v1/payroll/runs/{$runId}/approvals/{$financeStep['id']}", ['decision' => 'approved'])
            ->assertStatus(422);

        // HR (payroll.run) approves step 1, then Finance step 2, then Owner step 3 → run approved.
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $hrStep = collect($steps)->firstWhere('stage', 'HR');
        $this->postJson("/api/v1/payroll/runs/{$runId}/approvals/{$hrStep['id']}", ['decision' => 'approved'])->assertOk();

        Sanctum::actingAs($this->newUser($this->tenant, 'finance'));
        $this->postJson("/api/v1/payroll/runs/{$runId}/approvals/{$financeStep['id']}", ['decision' => 'approved'])->assertOk();

        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin')); // Owner step needs payroll.lock
        $ownerStep = collect($steps)->firstWhere('stage', 'Owner');
        $this->postJson("/api/v1/payroll/runs/{$runId}/approvals/{$ownerStep['id']}", ['decision' => 'approved'])->assertOk();

        $this->getJson("/api/v1/payroll/runs/{$runId}")->assertJsonPath('data.status', 'approved');
    }

    public function test_employee_cannot_act_on_approval_step(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));
        $runId = $this->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 10])->json('data.id');
        $this->postJson("/api/v1/payroll/runs/{$runId}/calculate")->assertStatus(202);
        $hrStep = $this->getJson("/api/v1/payroll/runs/{$runId}/approvals")->json('data.0');

        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson("/api/v1/payroll/runs/{$runId}/approvals/{$hrStep['id']}", ['decision' => 'approved'])
            ->assertStatus(403);
    }

    public function test_run_is_isolated_across_tenants(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));
        $runId = $this->postJson('/api/v1/payroll/runs', ['period_year' => 2026, 'period_month' => 9])->json('data.id');

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'company_admin'));

        $this->getJson("/api/v1/payroll/runs/{$runId}")->assertNotFound();
    }
}
