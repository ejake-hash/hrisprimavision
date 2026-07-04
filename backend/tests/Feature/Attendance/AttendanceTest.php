<?php

namespace Tests\Feature\Attendance;

use App\Domains\Attendance\Services\AttendanceService;
use App\Domains\Attendance\Services\OvertimeService;
use App\Domains\Core\Models\Employee;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\Payslip;
use App\Domains\Payroll\Models\PayslipLine;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Payroll\Services\PayrollRunService;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Database\Seeders\ComplianceReferenceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class AttendanceTest extends TestCase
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

    public function test_overtime_multiplier_units_follow_pp35(): void
    {
        $svc = app(OvertimeService::class);
        // Workday: 1h = 1.5; 2h = 1.5 + 2 = 3.5; 3h = 1.5 + 2×2 = 5.5.
        $this->assertEqualsWithDelta(1.5, $svc->multiplierUnits(1, false), 0.001);
        $this->assertEqualsWithDelta(3.5, $svc->multiplierUnits(2, false), 0.001);
        $this->assertEqualsWithDelta(5.5, $svc->multiplierUnits(3, false), 0.001);
        // Holiday (5-day week): 8h = 16; 9h = 16 + 3 = 19; 10h = 19 + 4 = 23.
        $this->assertEqualsWithDelta(16, $svc->multiplierUnits(8, true), 0.001);
        $this->assertEqualsWithDelta(19, $svc->multiplierUnits(9, true), 0.001);
        $this->assertEqualsWithDelta(23, $svc->multiplierUnits(10, true), 0.001);
    }

    public function test_workday_overtime_capped_at_four_hours(): void
    {
        $this->expectException(\RuntimeException::class);
        app(OvertimeService::class)->request(1, '2026-07-06', 5, false, null);
    }

    public function test_clock_in_marks_late_and_clock_out_computes_minutes(): void
    {
        $employee = Employee::factory()->create();
        $svc = app(AttendanceService::class);

        $in = $svc->clockIn($employee->id, Carbon::parse('2026-07-06 08:30:00'));
        $this->assertSame('late', $in->status);
        $this->assertSame(30, $in->late_minutes); // 08:00 → 08:30

        $out = $svc->clockOut($employee->id, Carbon::parse('2026-07-06 17:00:00'));
        $this->assertSame(510, $out->work_minutes); // 08:30 → 17:00 = 8h30m
    }

    public function test_approved_overtime_is_paid_via_payroll(): void
    {
        $this->seed(ComplianceReferenceSeeder::class);

        $employee = Employee::factory()->create(['ptkp_status' => 'K/0', 'bpjs_tk_number' => null]);
        $c = SalaryComponent::create([
            'code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning',
            'taxable' => true, 'is_bpjs_base' => true, 'active' => true,
        ]);
        // upah 17.300.000 → upah/jam = 17.300.000 / 173 = 100.000.
        EmployeeSalaryComponent::create([
            'employee_id' => $employee->id, 'salary_component_id' => $c->id, 'amount' => 17_300_000, 'effective_date' => '2026-01-01',
        ]);

        $ot = app(OvertimeService::class)->request($employee->id, '2026-07-06', 2, false, null); // 3.5 units
        app(OvertimeService::class)->act($ot->fresh(), 'approved', 1);

        $run = app(PayrollRunService::class)->calculate(2026, 7);
        $slip = Payslip::where('payroll_run_id', $run->id)->firstOrFail();

        // Overtime pay = 100.000 × 3.5 = 350.000 → gross 17.300.000 + 350.000.
        $line = PayslipLine::where('payslip_id', $slip->id)->where('code', 'OVERTIME')->firstOrFail();
        $this->assertEqualsWithDelta(350_000, (float) $line->amount, 0.01);
        $this->assertEqualsWithDelta(17_650_000, (float) $slip->gross, 0.01);
    }

    public function test_clock_in_and_overtime_via_api(): void
    {
        $employee = Employee::factory()->create();
        $this->forTenant($this->tenant->id);
        $staff = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Staff', 'employee_id' => $employee->id,
            'email' => uniqid().'@test.local', 'password' => 'password', 'status' => 'active',
        ]);
        (new \App\Domains\Identity\Actions\ProvisionTenantRoles)($this->tenant->id);
        $staff->assignRole('employee');

        Sanctum::actingAs($staff);
        // Clock-in creates the day's attendance record → 201 Created.
        $this->postJson('/api/v1/attendance/clock-in')->assertStatus(201)->assertJsonPath('data.employee_id', $employee->id);

        $otId = $this->postJson('/api/v1/overtime', ['work_date' => '2026-07-06', 'hours' => 2])
            ->assertStatus(201)->assertJsonPath('data.multiplier_units', '3.500')->json('data.id');

        // Employee cannot approve their own overtime.
        $this->postJson("/api/v1/overtime/{$otId}/act", ['decision' => 'approved'])->assertStatus(403);

        // Manager approves.
        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));
        $this->postJson("/api/v1/overtime/{$otId}/act", ['decision' => 'approved'])
            ->assertOk()->assertJsonPath('data.status', 'approved');
    }
}
