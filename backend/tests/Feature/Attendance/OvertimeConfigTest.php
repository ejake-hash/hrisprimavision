<?php

namespace Tests\Feature\Attendance;

use App\Domains\Attendance\Services\OvertimeService;
use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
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

class OvertimeConfigTest extends TestCase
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

    private function svc(): OvertimeService
    {
        return app(OvertimeService::class);
    }

    private function hospitalMinuteConfig(float $ratePerMinute = 1_000): void
    {
        $s = app(Settings::class);
        $s->set('overtime.unit', 'minutes');
        $s->set('overtime.loyalty_deduction_minutes', 30);
        $s->set('overtime.categories', [
            'LEMBUR' => ['basis' => 'per_minute', 'rate' => $ratePerMinute, 'taxable' => true, 'label' => 'Lembur'],
        ]);
    }

    public function test_minute_entry_applies_loyalty_deduction(): void
    {
        $this->hospitalMinuteConfig();
        $employee = Employee::factory()->create();

        $ot = $this->svc()->request($employee->id, '2026-07-06', 210, false, null); // 210 − 30 = 180 net
        $this->assertSame(210, $ot->minutes);         // raw entered, for audit
        $this->assertSame('3.00', $ot->hours);        // 180 net minutes = 3.00h
        $this->assertNull($ot->quantity);

        // per_minute pay = 180 net minutes × 1.000.
        $this->assertEqualsWithDelta(180_000, $this->svc()->payFor($ot->fresh(), 0, 0), 0.01);
    }

    public function test_loyalty_can_zero_out_a_short_entry(): void
    {
        $this->hospitalMinuteConfig();
        $employee = Employee::factory()->create();

        $ot = $this->svc()->request($employee->id, '2026-07-06', 20, false, null); // 20 − 30 = 0
        $this->assertEqualsWithDelta(0, $this->svc()->payFor($ot->fresh(), 0, 0), 0.01);
    }

    public function test_per_day_category_pays_by_quantity_and_rate(): void
    {
        app(Settings::class)->set('overtime.categories', [
            'LEMBUR' => ['basis' => 'pp35', 'taxable' => true, 'label' => 'Lembur'],
            'RAWAT_INAP' => ['basis' => 'per_day', 'rate' => 50_000, 'taxable' => true, 'label' => 'Rawat Inap'],
        ]);
        $employee = Employee::factory()->create();

        $ot = $this->svc()->request($employee->id, '2026-07-06', 2, false, null, 'RAWAT_INAP');
        $this->assertEqualsWithDelta(2, (float) $ot->quantity, 0.01);
        $this->assertNull($ot->hours);
        $this->assertEqualsWithDelta(100_000, $this->svc()->payFor($ot->fresh(), 0, 0), 0.01); // 2 × 50k
    }

    public function test_leave_credit_category_pays_no_cash(): void
    {
        app(Settings::class)->set('overtime.categories', [
            'GANTI_CUTI' => ['basis' => 'leave_credit', 'taxable' => false, 'label' => 'Ganti Cuti'],
        ]);
        $employee = Employee::factory()->create();

        $ot = $this->svc()->request($employee->id, '2026-07-06', 1, false, null, 'GANTI_CUTI');
        $this->assertEqualsWithDelta(0, $this->svc()->payFor($ot->fresh(), 100_000, 500_000), 0.01);
    }

    public function test_pp35_cap_can_be_lifted(): void
    {
        $s = app(Settings::class);
        $s->set('overtime.unit', 'minutes');
        $s->set('overtime.max_workday_hours', null); // no cap
        $employee = Employee::factory()->create();

        // 300 minutes = 5h on a workday: allowed now, PP35 units = 1.5 + 2×4 = 9.5.
        $ot = $this->svc()->request($employee->id, '2026-07-06', 300, false, null);
        $this->assertEqualsWithDelta(9.5, (float) $ot->multiplier_units, 0.001);
    }

    public function test_legacy_pp35_workday_cap_still_enforced_by_default(): void
    {
        $employee = Employee::factory()->create();
        $this->expectException(\RuntimeException::class);
        $this->svc()->request($employee->id, '2026-07-06', 5, false, null); // 5h > 4h default cap
    }

    public function test_minute_overtime_paid_end_to_end_via_payroll(): void
    {
        $this->seed(ComplianceReferenceSeeder::class);
        $this->hospitalMinuteConfig();

        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null, 'bpjs_kesehatan_number' => null]);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => 10_000_000, 'effective_date' => '2026-01-01',
        ]);

        $ot = $this->svc()->request($employee->id, '2026-07-06', 210, false, null); // 180 net × 1.000 = 180k
        $this->svc()->act($ot->fresh(), 'approved', 1);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $line = PayslipLine::where('payslip_id', $slip->id)->where('code', 'OVERTIME')->firstOrFail();
        $this->assertEqualsWithDelta(180_000, (float) $line->amount, 0.01);
    }
}
