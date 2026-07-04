<?php

namespace Tests\Feature\Reimbursement;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\PayslipLine;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Reimbursement\Models\ReimbursementCategory;
use App\Domains\Reimbursement\Models\ReimbursementRequest;
use App\Domains\Reimbursement\Services\ReimbursementService;
use App\Domains\Tenancy\Models\Tenant;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ReimbursementTest extends TestCase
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

    private function category(bool $taxable = false, ?float $max = null): ReimbursementCategory
    {
        return ReimbursementCategory::create([
            'code' => 'TRANSPORT', 'name' => 'Transportasi', 'requires_receipt' => true,
            'taxable' => $taxable, 'max_amount' => $max, 'active' => true,
        ]);
    }

    public function test_claim_over_category_max_is_rejected(): void
    {
        $cat = $this->category(max: 500_000);
        $employee = Employee::factory()->create();

        $this->expectException(\RuntimeException::class);
        app(ReimbursementService::class)->request($employee->id, $cat, '2026-07-10', 750_000, null, true, null);
    }

    public function test_approved_claim_is_paid_via_payroll_and_marked_paid_on_run_approval(): void
    {
        $this->seed(ComplianceReferenceSeeder::class);

        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $c = SalaryComponent::create(['code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning', 'taxable' => true, 'is_bpjs_base' => true, 'active' => true]);
        EmployeeSalaryComponent::create(['employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => 10_000_000, 'effective_date' => '2026-01-01']);

        $svc = app(ReimbursementService::class);
        $claim = $svc->request($employee->id, $this->category(), '2026-07-10', 250_000, 'Taksi', true, null);
        $svc->approve($claim->fresh(), userId: 1);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // Non-taxable reimbursement adds to gross (10.000.000 + 250.000) but not to PPh bruto.
        $this->assertEqualsWithDelta(10_250_000, (float) $slip->gross, 0.01);
        $this->assertEqualsWithDelta(10_000_000, (float) $slip->taxable_gross, 0.01);
        $this->assertDatabaseHas('payslip_lines', ['payslip_id' => $slip->id, 'code' => 'REIMBURSEMENT']);

        // Still 'approved' before run approval (recalc-safe); 'paid' after.
        $this->assertSame('approved', ReimbursementRequest::find($claim->id)->status);
        app(PayrollRunService::class)->approve($run, approvedBy: 1);
        $this->assertSame('paid', ReimbursementRequest::find($claim->id)->status);
    }

    public function test_request_and_approve_via_api(): void
    {
        $cat = $this->category();
        $employee = Employee::factory()->create();

        Sanctum::actingAs($this->newUser($this->tenant, 'manager')); // has reimbursement.request
        $id = $this->postJson('/api/v1/reimbursement/requests', [
            'reimbursement_category_id' => $cat->id, 'employee_id' => $employee->id,
            'expense_date' => '2026-07-10', 'amount' => 300_000,
        ])->assertStatus(201)->json('data.id');

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin')); // has reimbursement.approve
        $this->postJson("/api/v1/reimbursement/requests/{$id}/approve")
            ->assertOk()->assertJsonPath('data.status', 'approved');
    }

    public function test_claim_isolated_across_tenants(): void
    {
        $cat = $this->category();
        $employee = Employee::factory()->create();
        $claim = app(ReimbursementService::class)->request($employee->id, $cat, '2026-07-10', 100_000, null, true, null);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'company_admin'));
        $this->postJson("/api/v1/reimbursement/requests/{$claim->id}/approve")->assertNotFound();
    }
}
