<?php

namespace Tests\Feature\Attendance;

use App\Domains\Attendance\Models\AttendanceRecord;
use App\Domains\Attendance\Services\AttendanceService;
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
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AttendanceDeductionTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->seed(ComplianceReferenceSeeder::class);
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
    }

    private function employeeWithSalary(): Employee
    {
        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null, 'bpjs_kesehatan_number' => null]);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        EmployeeSalaryComponent::create([
            'employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => 10_000_000, 'effective_date' => '2026-01-01',
        ]);

        return $employee;
    }

    public function test_mark_rejects_status_outside_the_configured_list(): void
    {
        $employee = Employee::factory()->create();
        $this->expectException(\RuntimeException::class);
        app(AttendanceService::class)->mark($employee->id, '2026-07-06', 'bogus_status');
    }

    public function test_mark_records_alpa_status(): void
    {
        $employee = Employee::factory()->create();
        $rec = app(AttendanceService::class)->mark($employee->id, '2026-07-06', 'alpa', 'Tanpa keterangan');

        $this->assertSame('alpa', $rec->status);
        $this->assertSame('Tanpa keterangan', $rec->note);
    }

    public function test_no_attendance_deduction_by_default(): void
    {
        $employee = $this->employeeWithSalary();
        app(AttendanceService::class)->mark($employee->id, '2026-07-06', 'alpa');

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // Defaults keep deductions off → no ALPA/LATE lines at all.
        $this->assertSame(0, PayslipLine::where('payslip_id', $slip->id)->whereIn('code', ['ALPA', 'LATE'])->count());
    }

    public function test_alpa_days_deduct_pay_when_enabled(): void
    {
        app(Settings::class)->set('payroll.deduct_alpa', true);
        app(Settings::class)->set('payroll.alpa_deduction_per_day', 500_000);

        $employee = $this->employeeWithSalary();
        app(AttendanceService::class)->mark($employee->id, '2026-07-06', 'alpa');
        app(AttendanceService::class)->mark($employee->id, '2026-07-08', 'absent');

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $line = PayslipLine::where('payslip_id', $slip->id)->where('code', 'ALPA')->firstOrFail();
        $this->assertEqualsWithDelta(1_000_000, (float) $line->amount, 0.01); // 2 days × 500k
        // net = gross 10M − PPh21 (200k on 10M taxable) − ALPA 1M.
        $this->assertEqualsWithDelta(8_800_000, (float) $slip->net, 0.01);
    }

    public function test_late_minutes_deduct_pay_when_enabled(): void
    {
        app(Settings::class)->set('payroll.deduct_late', true);
        app(Settings::class)->set('payroll.late_deduction_per_minute', 1_000);

        $employee = $this->employeeWithSalary();
        // Two late days totalling 60 minutes.
        AttendanceRecord::create(['employee_id' => $employee->id, 'work_date' => '2026-07-06', 'status' => 'late', 'late_minutes' => 25]);
        AttendanceRecord::create(['employee_id' => $employee->id, 'work_date' => '2026-07-07', 'status' => 'late', 'late_minutes' => 35]);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        $line = PayslipLine::where('payslip_id', $slip->id)->where('code', 'LATE')->firstOrFail();
        $this->assertEqualsWithDelta(60_000, (float) $line->amount, 0.01); // 60 min × 1.000
        // net = gross 10M − PPh21 (200k) − late 60k.
        $this->assertEqualsWithDelta(9_740_000, (float) $slip->net, 0.01);
    }

    public function test_mark_endpoint_requires_correct_permission(): void
    {
        $employee = Employee::factory()->create();

        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson('/api/v1/attendance/mark', [
            'employee_id' => $employee->id, 'work_date' => '2026-07-06', 'status' => 'alpa',
        ])->assertForbidden();

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $this->postJson('/api/v1/attendance/mark', [
            'employee_id' => $employee->id, 'work_date' => '2026-07-06', 'status' => 'alpa',
        ])->assertStatus(201)->assertJsonPath('data.status', 'alpa');
    }
}
