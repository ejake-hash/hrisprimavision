<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\EmployeeBankAccount;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\PayrollAdjustment;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollAdjustmentService;
use App\Domains\Payroll\Services\PayrollReportService;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Models\Tenant;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PayrollF2Test extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
        $this->seed(ComplianceReferenceSeeder::class);
    }

    private function employeeWithBasic(float $basic = 10_000_000): Employee
    {
        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $c = SalaryComponent::firstOrCreate(['code' => 'BASIC'], ['name' => 'Gaji Pokok', 'type' => 'earning', 'taxable' => true, 'is_bpjs_base' => true, 'active' => true]);
        EmployeeSalaryComponent::create(['employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => $basic, 'effective_date' => '2026-01-01']);

        return $employee;
    }

    public function test_adjustment_earning_flows_into_payroll_and_marks_applied_on_approval(): void
    {
        $employee = $this->employeeWithBasic();
        $adj = app(PayrollAdjustmentService::class)->record($employee->id, 2026, 7, 'earning', 500_000, 'Rapel kenaikan', true, 1);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $this->assertEqualsWithDelta(10_500_000, (float) $slip->gross, 0.01);
        $this->assertEqualsWithDelta(10_500_000, (float) $slip->taxable_gross, 0.01); // taxable adjustment in bruto
        $this->assertDatabaseHas('payslip_lines', ['payslip_id' => $slip->id, 'code' => 'ADJUSTMENT']);

        $this->assertSame('pending', PayrollAdjustment::find($adj->id)->status);
        app(PayrollRunService::class)->approve($run, approvedBy: 1);
        $this->assertSame('applied', PayrollAdjustment::find($adj->id)->status);
    }

    public function test_adjustment_deduction_reduces_net(): void
    {
        $employee = $this->employeeWithBasic();
        $baseline = app(PayrollRunService::class)->calculate(2026, 5);
        $baseNet = (float) Payslip::where('payroll_run_id', $baseline->id)->firstOrFail()->net;

        app(PayrollAdjustmentService::class)->record($employee->id, 2026, 6, 'deduction', 300_000, 'Koreksi lebih bayar', false, 1);
        $run = app(PayrollRunService::class)->calculate(2026, 6);
        $net = (float) Payslip::where('payroll_run_id', $run->id)->firstOrFail()->net;

        $this->assertEqualsWithDelta($baseNet - 300_000, $net, 0.01);
    }

    public function test_cannot_record_adjustment_for_finalized_period(): void
    {
        $this->employeeWithBasic();
        $run = app(PayrollRunService::class)->calculate(2026, 8);
        app(PayrollRunService::class)->approve($run, approvedBy: 1);

        $this->expectException(\RuntimeException::class);
        app(PayrollAdjustmentService::class)->record(Employee::first()->id, 2026, 8, 'earning', 100_000, 'x', true, 1);
    }

    public function test_disbursement_and_bukti_potong_reports(): void
    {
        $employee = $this->employeeWithBasic();
        EmployeeBankAccount::create(['employee_id' => $employee->id, 'bank_code' => '014', 'bank_name' => 'BCA', 'account_number' => '1234567890', 'account_holder' => $employee->full_name, 'is_primary' => true]);

        $run = app(PayrollRunService::class)->calculate(2026, 9);
        app(PayrollRunService::class)->approve($run, approvedBy: 1);

        $disb = app(PayrollReportService::class)->disbursement($run);
        $this->assertCount(1, $disb);
        $this->assertSame('1234567890', $disb[0]['account_number']); // decrypted
        $this->assertGreaterThan(0, $disb[0]['amount']);

        $a1 = app(PayrollReportService::class)->buktiPotongA1($employee->id, 2026);
        $this->assertSame(1, $a1['months_included']);
        $this->assertGreaterThan(0, $a1['pph21'] + $a1['net']);
    }

    public function test_adjustment_isolated_across_tenants(): void
    {
        $employee = $this->employeeWithBasic();
        $adj = app(PayrollAdjustmentService::class)->record($employee->id, 2026, 10, 'earning', 100_000, 'x', true, 1);

        $tenantB = $this->newTenant();
        \Laravel\Sanctum\Sanctum::actingAs($this->newUser($tenantB, 'company_admin'));
        $this->postJson("/api/v1/payroll/adjustments/{$adj->id}/void")->assertNotFound();
    }
}
