<?php

namespace Tests\Feature\Payroll;

use App\Domains\Attendance\Services\OvertimeService;
use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\PayrollRun;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\PayslipLine;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Models\Tenant;
use App\Domains\Tenancy\Support\Settings;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PayrollCutoffTest extends TestCase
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

    private function newRun(int $year, int $month): PayrollRun
    {
        return new PayrollRun(['period_year' => $year, 'period_month' => $month]);
    }

    public function test_default_period_is_the_calendar_month(): void
    {
        $run = $this->newRun(2026, 7);
        $this->assertSame('2026-07-01', $run->periodStart()->toDateString());
        $this->assertSame('2026-07-31', $run->periodEnd()->toDateString());
    }

    public function test_cutoff_day_shifts_the_period_across_months(): void
    {
        app(Settings::class)->set('payroll.cutoff_day', 25);

        $run = $this->newRun(2026, 7);
        $this->assertSame('2026-06-26', $run->periodStart()->toDateString());
        $this->assertSame('2026-07-25', $run->periodEnd()->toDateString());
    }

    public function test_cutoff_day_clamps_to_short_months(): void
    {
        app(Settings::class)->set('payroll.cutoff_day', 31);

        $run = $this->newRun(2026, 2); // February
        $this->assertSame('2026-02-01', $run->periodStart()->toDateString());
        $this->assertSame('2026-02-28', $run->periodEnd()->toDateString());
    }

    public function test_overtime_in_the_cross_month_window_is_paid_in_that_run(): void
    {
        $this->seed(ComplianceReferenceSeeder::class);
        app(Settings::class)->set('payroll.cutoff_day', 25);

        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null, 'bpjs_kesehatan_number' => null]);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => 17_300_000, 'effective_date' => '2026-01-01',
        ]);

        // Overtime on 26 June falls into the July run's window (26 Jun – 25 Jul).
        $ot = app(OvertimeService::class)->request($employee->id, '2026-06-26', 2, false, null); // 3.5 units
        app(OvertimeService::class)->act($ot->fresh(), 'approved', 1);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $line = PayslipLine::where('payslip_id', $slip->id)->where('code', 'OVERTIME')->firstOrFail();
        $this->assertEqualsWithDelta(350_000, (float) $line->amount, 0.01); // 100k/unit × 3.5
    }
}
