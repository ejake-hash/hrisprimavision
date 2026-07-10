<?php

namespace Tests\Feature\Attendance;

use App\Domains\Attendance\Models\Shift;
use App\Domains\Attendance\Services\AttendanceService;
use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

/** Monthly roster proposals with berjenjang approval (FR-ATT-8 extension). */
class RosterPeriodTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedPermissions();
        $this->tenant = $this->newTenant();
        $this->forTenant($this->tenant->id);
        (new ProvisionTenantRoles)($this->tenant->id);
    }

    private function linkedUser(string $role, ?int $employeeId): User
    {
        $this->forTenant($this->tenant->id);
        $user = User::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'User',
            'employee_id' => $employeeId,
            'email' => uniqid().'@test.local',
            'password' => 'password',
            'status' => 'active',
        ]);
        $user->assignRole($role);

        return $user;
    }

    public function test_assignments_are_effective_only_after_approval(): void
    {
        $dept = Department::create(['name' => 'Bedah', 'code' => 'BDH']);
        $emp = Employee::factory()->create(['department_id' => $dept->id]);
        $shift = Shift::create(['name' => 'Siang', 'department_id' => $dept->id, 'start_time' => '13:00', 'end_time' => '21:00']);

        $admin = $this->newUser($this->tenant, 'company_admin');
        Sanctum::actingAs($admin);

        // Open a draft period for the department + month.
        $periodId = $this->postJson('/api/v1/attendance/roster-periods', [
            'department_id' => $dept->id, 'year' => 2026, 'month' => 7,
        ])->assertStatus(201)->assertJsonPath('data.status', 'draft')->json('data.id');

        // Assign the shift across a few days.
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/assign", [
            'shift_id' => $shift->id, 'employee_ids' => [$emp->id], 'from' => '2026-07-06', 'to' => '2026-07-08',
        ])->assertStatus(201)->assertJsonPath('data.assignments_count', 3);

        // BEFORE approval: not effective — roster view is empty and lateness falls back to 08:00.
        $this->getJson('/api/v1/attendance/roster?from=2026-07-06&to=2026-07-08')
            ->assertOk()->assertJsonCount(0, 'data');

        $this->forTenant($this->tenant->id); // re-establish RLS context after API calls reset the GUC
        $before = app(AttendanceService::class)->clockIn($emp->id, Carbon::parse('2026-07-06 13:10:00'));
        $this->assertSame('late', $before->status);
        $this->assertSame(310, $before->late_minutes); // judged vs 08:00, not the (unapproved) 13:00 shift

        // Submit → approve.
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/submit")
            ->assertOk()->assertJsonPath('data.status', 'submitted');
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/act", ['decision' => 'approved'])
            ->assertOk()->assertJsonPath('data.status', 'approved');

        // AFTER approval: effective — roster view shows the rows.
        $this->getJson('/api/v1/attendance/roster?from=2026-07-06&to=2026-07-08')
            ->assertOk()->assertJsonCount(3, 'data');

        // Lateness now judged against the approved 13:00 shift (10 min, not 310) —
        // emp already has an approved assignment on 2026-07-07.
        $this->forTenant($this->tenant->id);
        $rec = app(AttendanceService::class)->clockIn($emp->id, Carbon::parse('2026-07-07 13:10:00'));
        $this->assertSame(10, $rec->late_minutes);
    }

    public function test_unit_head_is_scoped_to_own_department(): void
    {
        $deptA = Department::create(['name' => 'Bedah', 'code' => 'BDH']);
        $deptB = Department::create(['name' => 'Farmasi', 'code' => 'FRM']);
        $headEmp = Employee::factory()->create(['department_id' => $deptA->id]);
        $staffA = Employee::factory()->create(['department_id' => $deptA->id]);
        $staffB = Employee::factory()->create(['department_id' => $deptB->id]);
        $shift = Shift::create(['name' => 'Pagi', 'department_id' => $deptA->id, 'start_time' => '08:00', 'end_time' => '16:00']);

        $head = $this->linkedUser('manager', $headEmp->id); // roster.propose only, scoped to deptA
        Sanctum::actingAs($head);

        // Cannot open a period for another department.
        $this->postJson('/api/v1/attendance/roster-periods', ['department_id' => $deptB->id, 'year' => 2026, 'month' => 8])
            ->assertStatus(403);

        // Can open a period for its own department.
        $periodId = $this->postJson('/api/v1/attendance/roster-periods', ['department_id' => $deptA->id, 'year' => 2026, 'month' => 8])
            ->assertStatus(201)->json('data.id');

        // Cannot include an employee from another department.
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/assign", [
            'shift_id' => $shift->id, 'employee_ids' => [$staffA->id, $staffB->id], 'from' => '2026-08-01', 'to' => '2026-08-01',
        ])->assertStatus(422);

        // Same-department employee is accepted.
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/assign", [
            'shift_id' => $shift->id, 'employee_ids' => [$staffA->id], 'from' => '2026-08-01', 'to' => '2026-08-01',
        ])->assertStatus(201);
    }

    public function test_submitted_roster_appears_in_inbox_and_proposer_cannot_self_approve(): void
    {
        $dept = Department::create(['name' => 'IGD', 'code' => 'IGD']);
        $headEmp = Employee::factory()->create(['department_id' => $dept->id]);
        $staff = Employee::factory()->create(['department_id' => $dept->id]);
        $shift = Shift::create(['name' => 'Pagi', 'department_id' => $dept->id, 'start_time' => '08:00', 'end_time' => '16:00']);

        $head = $this->linkedUser('manager', $headEmp->id);
        Sanctum::actingAs($head);

        $periodId = $this->postJson('/api/v1/attendance/roster-periods', ['department_id' => $dept->id, 'year' => 2026, 'month' => 9])
            ->json('data.id');
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/assign", [
            'shift_id' => $shift->id, 'employee_ids' => [$staff->id], 'from' => '2026-09-01', 'to' => '2026-09-02',
        ])->assertStatus(201);
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/submit")->assertOk();

        // A unit head (roster.propose, no roster.approve) cannot approve.
        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/act", ['decision' => 'approved'])->assertStatus(403);

        // The director sees it in the unified approvals inbox and approves it there.
        $director = $this->newUser($this->tenant, 'company_admin');
        Sanctum::actingAs($director);
        $this->getJson('/api/v1/ess/approvals')
            ->assertOk()
            ->assertJsonFragment(['module' => 'roster']);

        $this->postJson("/api/v1/attendance/roster-periods/{$periodId}/act", ['decision' => 'approved'])
            ->assertOk()->assertJsonPath('data.status', 'approved');
    }
}
