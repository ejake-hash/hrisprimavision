<?php

namespace Tests\Feature\Core;

use App\Domains\Core\Actions\ApplyDueJobMovements;
use App\Domains\Core\Actions\SendExpiryReminders;
use App\Domains\Core\Models\Department;
use App\Domains\Core\Models\Employee;
use App\Domains\Core\Models\EmployeeChecklistItem;
use App\Domains\Core\Models\EmployeeContract;
use App\Domains\Core\Models\Position;
use App\Domains\Core\Services\ChecklistService;
use App\Domains\Core\Services\JobMovementService;
use App\Domains\Payroll\Models\EmployeeSalaryComponent;
use App\Domains\Payroll\Models\SalaryComponent;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class JobMovementTest extends TestCase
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

    private function basicComponent(): SalaryComponent
    {
        return SalaryComponent::create(['code' => 'BASIC', 'name' => 'Gaji Pokok', 'type' => 'earning', 'taxable' => true, 'is_bpjs_base' => true, 'active' => true]);
    }

    public function test_immediate_movement_applies_position_and_salary(): void
    {
        $this->travelTo('2026-08-01');

        $basic = $this->basicComponent();
        $dept = Department::create(['name' => 'Teknologi']);
        $pos = Position::create(['title' => 'Senior Engineer', 'department_id' => $dept->id]);
        $employee = Employee::factory()->create();
        EmployeeSalaryComponent::create(['employee_id' => $employee->id, 'salary_component_id' => $basic->id, 'amount' => 5_000_000, 'effective_date' => '2026-01-01']);

        app(JobMovementService::class)->record($employee->id, '2026-08-01', 'promotion', $pos->id, $dept->id, 7_000_000, 'Promosi tahunan');

        $employee->refresh();
        $this->assertSame($pos->id, $employee->position_id);
        $this->assertSame($dept->id, $employee->department_id);

        // Old BASIC row closed the day before; new BASIC row in force from the effective date.
        $active = EmployeeSalaryComponent::where('employee_id', $employee->id)
            ->where('salary_component_id', $basic->id)->activeOn('2026-08-01')->get();
        $this->assertCount(1, $active);
        $this->assertEqualsWithDelta(7_000_000, (float) $active->first()->amount, 0.01);

        $this->assertDatabaseHas('employment_histories', ['employee_id' => $employee->id, 'to_salary' => 7000000, 'event_type' => 'promotion']);
    }

    public function test_future_movement_is_deferred_until_apply_due(): void
    {
        $this->travelTo('2026-08-01');
        $dept = Department::create(['name' => 'Ops']);
        $employee = Employee::factory()->create();

        $history = app(JobMovementService::class)->record($employee->id, '2026-09-01', 'mutation', null, $dept->id, null);
        $this->assertNull($history->applied_at);
        $this->assertNull($employee->refresh()->department_id);

        // Before the date: nothing due.
        $this->assertSame(0, app(ApplyDueJobMovements::class)());

        // On/after the date: applied.
        $this->travelTo('2026-09-02');
        $this->assertSame(1, app(ApplyDueJobMovements::class)());
        $this->forTenant($this->tenant->id);
        $this->assertSame($dept->id, $employee->refresh()->department_id);
    }

    public function test_onboarding_checklist_seeds_and_toggles(): void
    {
        $employee = Employee::factory()->create();
        $items = app(ChecklistService::class)->start($employee->id, 'onboarding');
        $this->assertCount(6, $items);

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $first = EmployeeChecklistItem::where('employee_id', $employee->id)->orderBy('position')->first();
        $this->postJson("/api/v1/checklist-items/{$first->id}/toggle", ['is_done' => true])
            ->assertOk()->assertJsonPath('data.is_done', true);
    }

    public function test_expiry_reminder_notifies_hr_for_contract_ending_in_30_days(): void
    {
        $this->travelTo('2026-08-01');
        $hr = $this->newUser($this->tenant, 'hr_admin'); // holds employee.update
        $employee = Employee::factory()->create();
        EmployeeContract::create(['employee_id' => $employee->id, 'type' => 'PKWT', 'start_date' => '2026-01-01', 'end_date' => '2026-08-31', 'status' => 'active']);

        $sent = app(SendExpiryReminders::class)(30); // 2026-08-01 + 30 = 2026-08-31
        $this->assertGreaterThanOrEqual(1, $sent);

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $hr->id, 'type' => 'contract.expiring']);
    }

    public function test_movement_api_isolated_across_tenants(): void
    {
        $employee = Employee::factory()->create();

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->postJson("/api/v1/employees/{$employee->id}/movements", [
            'effective_date' => '2026-08-01', 'event_type' => 'mutation', 'to_base_salary' => 9_000_000,
        ])->assertNotFound();
    }
}
