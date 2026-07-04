<?php

namespace Tests\Feature\Ess;

use App\Domains\Core\Models\Employee;
use App\Domains\Ess\Models\Notification;
use App\Domains\Ess\Services\Notifier;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Leave\Models\LeaveType;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class NotificationTest extends TestCase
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

    public function test_leave_submission_notifies_approvers_and_decision_notifies_employee(): void
    {
        $type = LeaveType::create(['code' => 'ANNUAL', 'name' => 'Cuti Tahunan', 'default_quota_days' => 12, 'paid' => true, 'requires_approval' => true, 'active' => true]);
        $employee = Employee::factory()->create();
        $staff = $this->staffFor($employee);
        $manager = $this->newUser($this->tenant, 'manager'); // holds leave.approve

        Sanctum::actingAs($staff);
        $reqId = $this->postJson('/api/v1/leave/requests', [
            'leave_type_id' => $type->id, 'start_date' => '2026-05-04', 'end_date' => '2026-05-06',
        ])->assertStatus(201)->json('data.id');

        // Approver was notified of the new request.
        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $manager->id, 'type' => 'leave.submitted']);

        // Manager approves → the requesting employee's user is notified.
        Sanctum::actingAs($manager);
        $this->postJson("/api/v1/leave/requests/{$reqId}/approve")->assertOk();

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $staff->id, 'type' => 'leave.decided']);
    }

    public function test_notification_feed_unread_count_and_mark_read(): void
    {
        $user = $this->newUser($this->tenant, 'employee');
        app(Notifier::class)->send($user->id, 'test', 'Halo', 'body');
        app(Notifier::class)->send($user->id, 'test', 'Halo 2', 'body');

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/ess/notifications/unread-count')->assertOk()->assertJsonPath('data.unread', 2);

        $id = $this->getJson('/api/v1/ess/notifications')->assertOk()->json('data.0.id');
        $this->postJson("/api/v1/ess/notifications/{$id}/read")->assertOk();
        $this->getJson('/api/v1/ess/notifications/unread-count')->assertOk()->assertJsonPath('data.unread', 1);

        $this->postJson('/api/v1/ess/notifications/read-all')->assertOk()->assertJsonPath('data.marked', 1);
        $this->getJson('/api/v1/ess/notifications/unread-count')->assertOk()->assertJsonPath('data.unread', 0);
    }

    public function test_approvals_inbox_lists_pending_leave_for_approvers_only(): void
    {
        $type = LeaveType::create(['code' => 'ANNUAL', 'name' => 'Cuti Tahunan', 'default_quota_days' => 12, 'paid' => true, 'requires_approval' => true, 'active' => true]);
        $employee = Employee::factory()->create();
        app(\App\Domains\Leave\Services\LeaveService::class)->request($employee->id, $type, '2026-05-04', '2026-05-06', null);

        // Manager (approver) sees the pending item.
        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));
        $this->getJson('/api/v1/ess/approvals')->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.module', 'leave');

        // Plain employee has no approve permission → empty inbox.
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->getJson('/api/v1/ess/approvals')->assertOk()->assertJsonPath('meta.total', 0);
    }

    public function test_notifications_isolated_across_tenants(): void
    {
        $userA = $this->newUser($this->tenant, 'employee');
        app(Notifier::class)->send($userA->id, 'test', 'A');

        $tenantB = $this->newTenant();
        $userB = $this->newUser($tenantB, 'employee');
        Sanctum::actingAs($userB);
        $this->getJson('/api/v1/ess/notifications')->assertOk()->assertJsonCount(0, 'data');
    }
}
