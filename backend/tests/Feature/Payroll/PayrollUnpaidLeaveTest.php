<?php

namespace Tests\Feature\Payroll;

use App\Domains\Core\Models\Employee;
use App\Domains\Leave\Models\LeaveType;
use App\Domains\Leave\Services\LeaveService;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\PayslipLine;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/** FR-LV-6: approved unpaid leave in a period cuts pay pro-rata on the payslip. */
class PayrollUnpaidLeaveTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ComplianceReferenceSeeder::class);
        $tenant = $this->newTenant();
        $this->forTenant($tenant->id);
    }

    public function test_unpaid_leave_deducts_pay_pro_rata(): void
    {
        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => 10_500_000, 'effective_date' => '2026-01-01',
        ]);

        // Approve a 2-working-day unpaid leave (Mon–Tue) within July 2026.
        $leave = app(LeaveService::class);
        $unpaidType = LeaveType::create(['code' => 'UNPAID', 'name' => 'Cuti Tanpa Bayar', 'default_quota_days' => 0, 'paid' => false, 'requires_approval' => true, 'active' => true]);
        $req = $leave->request($employee->id, $unpaidType, '2026-07-06', '2026-07-07', null);
        $leave->approve($req->fresh(), userId: 1);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $monthWorkingDays = $leave->workingDays('2026-07-01', '2026-07-31');
        $expected = round(10_500_000 / $monthWorkingDays * 2, 2);

        $this->assertEqualsWithDelta($expected, (float) $slip->other_deductions, 0.01);
        $this->assertDatabaseHas('payslip_lines', ['payslip_id' => $slip->id, 'code' => 'UNPAID_LEAVE']);

        $line = PayslipLine::where('payslip_id', $slip->id)->where('code', 'UNPAID_LEAVE')->first();
        $this->assertSame(2, $line->meta['unpaid_days']);
    }
}
