<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeLoan;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\PayslipLine;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Payroll\Services\ThrService;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PayrollThrLoanTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ComplianceReferenceSeeder::class);
        $tenant = $this->newTenant();
        $this->forTenant($tenant->id);
    }

    private function basic(Employee $e, float $amount): void
    {
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $e->id, 'salary_component_id' => $c->id,
            'amount' => $amount, 'effective_date' => '2024-01-01',
        ]);
    }

    public function test_loan_installment_is_deducted_and_settled_on_approval(): void
    {
        $e = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null, 'join_date' => '2024-01-01']);
        $this->basic($e, 10_000_000); // no BPJS (bpjs_tk null): taxable bruto 10jt → TER A 2% → PPh 200.000

        EmployeeLoan::create([
            'employee_id' => $e->id, 'principal' => 3_000_000, 'installment_amount' => 1_000_000,
            'tenor_months' => 3, 'remaining_balance' => 3_000_000, 'status' => 'active',
            'start_year' => 2026, 'start_month' => 7,
        ]);

        $service = app(PayrollRunService::class);
        $run = $service->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // net = 10.000.000 − 0 BPJS − 200.000 PPh − 1.000.000 angsuran = 8.800.000
        $this->assertEqualsWithDelta(200_000, (float) $slip->pph21, 0.01);
        $this->assertEqualsWithDelta(1_000_000, (float) $slip->other_deductions, 0.01);
        $this->assertEqualsWithDelta(8_800_000, (float) $slip->net, 0.01);
        $this->assertDatabaseHas('payslip_lines', ['payslip_id' => $slip->id, 'code' => 'LOAN']);

        // Balance only decrements on approval (recalc stays idempotent).
        $loan = EmployeeLoan::where('employee_id', $e->id)->firstOrFail();
        $this->assertEqualsWithDelta(3_000_000, (float) $loan->remaining_balance, 0.01);

        $service->approve($run, approvedBy: 1);
        $loan->refresh();
        $this->assertEqualsWithDelta(2_000_000, (float) $loan->remaining_balance, 0.01);
        $this->assertSame(1, $loan->installments_paid);
    }

    public function test_thr_full_entitlement_with_incremental_ter_tax(): void
    {
        $e = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null, 'join_date' => '2024-01-01']);
        $this->basic($e, 10_000_000); // upah = reg bruto = 10.000.000; tenure ≥ 12 → THR = 1× upah

        $run = app(ThrService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // THR = 10.000.000. Incremental TER (cat A): PPh(20jt)=9%×20jt=1.800.000 minus PPh(10jt)=2%×10jt=200.000.
        $this->assertSame('thr', $run->type);
        $this->assertEqualsWithDelta(10_000_000, (float) $slip->gross, 0.01);
        $this->assertEqualsWithDelta(1_600_000, (float) $slip->pph21, 0.01);
        $this->assertEqualsWithDelta(8_400_000, (float) $slip->net, 0.01);
    }

    public function test_thr_prorata_for_short_tenure(): void
    {
        // Joined 6 months before the THR reference month (period end 2026-07-31).
        $e = Employee::factory()->create(['ptkp_status' => 'TK/0', 'bpjs_tk_number' => null, 'join_date' => '2026-01-31']);
        $this->basic($e, 12_000_000);

        $run = app(ThrService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // Jan 31 → Jul 31 = 6 months → THR = 6/12 × 12.000.000 = 6.000.000.
        $this->assertEqualsWithDelta(6_000_000, (float) $slip->gross, 0.01);
    }
}
