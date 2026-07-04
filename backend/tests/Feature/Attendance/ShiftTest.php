<?php

namespace Tests\Feature\Attendance;

use App\Domains\Attendance\Models\Shift;
use App\Domains\Attendance\Models\ShiftAssignment;
use App\Domains\Attendance\Services\ShiftService;
use App\Domains\Core\Models\Employee;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ShiftTest extends TestCase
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

    private function shift(): Shift
    {
        return Shift::create(['name' => 'Pagi', 'code' => 'P', 'start_time' => '08:00', 'end_time' => '17:00', 'break_minutes' => 60]);
    }

    public function test_assign_rosters_shift_across_a_date_range_idempotently(): void
    {
        $shift = $this->shift();
        $e1 = Employee::factory()->create();
        $e2 = Employee::factory()->create();

        $svc = app(ShiftService::class);
        $dates = $svc->dateRange('2026-08-03', '2026-08-05'); // Mon-Wed = 3 dates
        $written = $svc->assign($shift, [$e1->id, $e2->id], $dates);

        $this->assertSame(6, $written); // 2 employees × 3 dates
        $this->assertSame(6, ShiftAssignment::count());

        // Re-assigning the same slots overwrites, not duplicates.
        $svc->assign($shift, [$e1->id], ['2026-08-03']);
        $this->assertSame(6, ShiftAssignment::count());
    }

    public function test_reassigning_a_date_overwrites_the_shift(): void
    {
        $pagi = $this->shift();
        $malam = Shift::create(['name' => 'Malam', 'code' => 'M', 'start_time' => '22:00', 'end_time' => '06:00', 'is_night' => true]);
        $e = Employee::factory()->create();

        $svc = app(ShiftService::class);
        $svc->assign($pagi, [$e->id], ['2026-08-10']);
        $svc->assign($malam, [$e->id], ['2026-08-10']);

        $assignment = ShiftAssignment::where('employee_id', $e->id)->where('work_date', '2026-08-10')->firstOrFail();
        $this->assertSame($malam->id, $assignment->shift_id);
    }

    public function test_roster_assign_via_api_and_view(): void
    {
        $shift = $this->shift();
        $e = Employee::factory()->create();

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin')); // attendance.correct + view_any
        $this->postJson('/api/v1/attendance/roster/assign', [
            'shift_id' => $shift->id, 'employee_ids' => [$e->id], 'from' => '2026-08-03', 'to' => '2026-08-04',
        ])->assertStatus(201)->assertJsonPath('data.assigned', 2);

        $this->getJson('/api/v1/attendance/roster?from=2026-08-01&to=2026-08-31')
            ->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_employee_cannot_create_shift(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson('/api/v1/attendance/shifts', ['name' => 'X', 'start_time' => '08:00', 'end_time' => '17:00'])->assertForbidden();
    }

    public function test_shift_isolated_across_tenants(): void
    {
        $shift = $this->shift();

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->putJson("/api/v1/attendance/shifts/{$shift->id}", ['name' => 'Hijacked'])->assertNotFound();
    }
}
