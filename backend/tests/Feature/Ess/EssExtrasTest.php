<?php

namespace Tests\Feature\Ess;

use App\Domains\Attendance\Services\AttendanceService;
use App\Domains\Core\Models\Employee;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Leave\Models\LeaveType;
use App\Domains\Leave\Services\LeaveService;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/** Covers the F2/ESS follow-ups: team leave calendar, directory, turnover, WFH attendance. */
class EssExtrasTest extends TestCase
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

    private function staffFor(Employee $employee): User
    {
        $this->forTenant($this->tenant->id);
        $user = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Staff', 'employee_id' => $employee->id,
            'email' => uniqid().'@test.local', 'password' => 'password', 'status' => 'active',
        ]);
        (new ProvisionTenantRoles)($this->tenant->id);
        $user->assignRole('employee');

        return $user;
    }

    public function test_team_calendar_lists_overlapping_leave_and_flags_conflicts(): void
    {
        $type = LeaveType::create(['code' => 'ANNUAL', 'name' => 'Cuti Tahunan', 'default_quota_days' => 20, 'paid' => true, 'requires_approval' => true, 'active' => true]);
        $svc = app(LeaveService::class);

        // Two employees off on overlapping dates → conflict on the shared day.
        $e1 = Employee::factory()->create();
        $e2 = Employee::factory()->create();
        $r1 = $svc->request($e1->id, $type, '2026-08-10', '2026-08-12', null); // Mon-Wed
        $r2 = $svc->request($e2->id, $type, '2026-08-12', '2026-08-14', null); // Wed-Fri
        $svc->approve($r1->fresh(), userId: 1);
        $svc->approve($r2->fresh(), userId: 1);

        Sanctum::actingAs($this->newUser($this->tenant, 'manager')); // leave.view_team
        $res = $this->getJson('/api/v1/leave/calendar?from=2026-08-01&to=2026-08-31')->assertOk();
        $res->assertJsonCount(2, 'data');
        $this->assertSame(2, $res->json('conflicts.2026-08-12')); // both off on the 12th
    }

    public function test_directory_lists_active_employees_without_sensitive_fields(): void
    {
        Employee::factory()->create(['full_name' => 'Rina Wijaya', 'status' => 'active', 'nik' => '1234567890123456']);
        $me = Employee::factory()->create(['status' => 'active']);

        Sanctum::actingAs($this->staffFor($me));
        $res = $this->getJson('/api/v1/ess/directory')->assertOk();

        $res->assertJsonCount(2, 'data');
        $first = $res->json('data.0');
        $this->assertArrayHasKey('full_name', $first);
        $this->assertArrayNotHasKey('nik', $first);
        $this->assertArrayNotHasKey('npwp', $first);
    }

    public function test_turnover_report_counts_hires_and_resignations(): void
    {
        Employee::factory()->create(['join_date' => '2026-03-05', 'status' => 'active']);
        Employee::factory()->create(['join_date' => '2025-01-01', 'resign_date' => '2026-07-20', 'status' => 'inactive']);

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $data = $this->getJson('/api/v1/reporting/turnover?year=2026')->assertOk()->json('data');

        $this->assertSame(1, $data['total_hires']);
        $this->assertSame(1, $data['total_resignations']);
        $this->assertSame(1, $data['months'][2]['hires']); // months[2] = March (the one hire)
        $this->assertSame(1, $data['months'][6]['resignations']); // months[6] = July (the resignation)
    }

    public function test_clock_in_records_wfh_mode(): void
    {
        $employee = Employee::factory()->create();
        $record = app(AttendanceService::class)->clockIn($employee->id, Carbon::parse('2026-08-03 09:00'), 'wfh');

        $this->assertSame('wfh', $record->work_mode);
    }
}
