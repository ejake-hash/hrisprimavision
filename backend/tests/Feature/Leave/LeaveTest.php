<?php

namespace Tests\Feature\Leave;

use App\Domains\Core\Models\Employee;
use App\Domains\Leave\Models\LeaveBalance;
use App\Domains\Leave\Models\LeaveRequest;
use App\Domains\Leave\Models\LeaveType;
use App\Domains\Leave\Services\LeaveService;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LeaveTest extends TestCase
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

    private function annualType(int $quota = 12): LeaveType
    {
        return LeaveType::create([
            'code' => 'ANNUAL', 'name' => 'Cuti Tahunan', 'default_quota_days' => $quota,
            'paid' => true, 'requires_approval' => true, 'active' => true,
        ]);
    }

    public function test_working_days_excludes_weekends(): void
    {
        // Mon 2026-01-05 → Fri 2026-01-16 spans two weekends → 10 working days.
        $this->assertSame(10, app(LeaveService::class)->workingDays('2026-01-05', '2026-01-16'));
    }

    public function test_request_holds_then_approval_deducts_balance(): void
    {
        $type = $this->annualType(12);
        $employee = Employee::factory()->create();

        $service = app(LeaveService::class);
        // Mon–Wed 2026-02-02..2026-02-04 = 3 working days.
        $req = $service->request($employee->id, $type, '2026-02-02', '2026-02-04', 'Keperluan keluarga');

        $balance = LeaveBalance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertEqualsWithDelta(3, (float) $balance->pending, 0.01);
        $this->assertEqualsWithDelta(0, (float) $balance->taken, 0.01);
        $this->assertEqualsWithDelta(9, $balance->available(), 0.01); // 12 − 0 − 3

        $service->approve($req->fresh(), userId: 1);
        $balance->refresh();
        $this->assertEqualsWithDelta(0, (float) $balance->pending, 0.01);
        $this->assertEqualsWithDelta(3, (float) $balance->taken, 0.01);
        $this->assertEqualsWithDelta(9, $balance->available(), 0.01);
    }

    public function test_rejection_releases_the_hold(): void
    {
        $type = $this->annualType(12);
        $employee = Employee::factory()->create();
        $service = app(LeaveService::class);

        $req = $service->request($employee->id, $type, '2026-03-02', '2026-03-06', null); // 5 days
        $service->reject($req->fresh(), userId: 1, note: 'Bentrok jadwal');

        $balance = LeaveBalance::where('employee_id', $employee->id)->firstOrFail();
        $this->assertEqualsWithDelta(0, (float) $balance->pending, 0.01);
        $this->assertEqualsWithDelta(12, $balance->available(), 0.01);
        $this->assertSame('rejected', $req->fresh()->status);
    }

    public function test_insufficient_balance_is_rejected(): void
    {
        $type = $this->annualType(2);
        $employee = Employee::factory()->create();

        $this->expectException(\RuntimeException::class);
        app(LeaveService::class)->request($employee->id, $type, '2026-04-06', '2026-04-10', null); // 5 > 2
    }

    public function test_employee_requests_and_manager_approves_via_api(): void
    {
        $type = $this->annualType(12);
        $employee = Employee::factory()->create();

        // Employee-linked user files their own leave.
        $this->forTenant($this->tenant->id);
        $staff = User::create([
            'tenant_id' => $this->tenant->id, 'name' => 'Staff', 'employee_id' => $employee->id,
            'email' => uniqid().'@test.local', 'password' => 'password', 'status' => 'active',
        ]);
        (new \App\Domains\Identity\Actions\ProvisionTenantRoles)($this->tenant->id);
        $staff->assignRole('employee');

        Sanctum::actingAs($staff);
        $reqId = $this->postJson('/api/v1/leave/requests', [
            'leave_type_id' => $type->id, 'start_date' => '2026-05-04', 'end_date' => '2026-05-06',
        ])->assertStatus(201)->assertJsonPath('data.days', '3.00')->json('data.id');

        // Manager approves.
        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));
        $this->postJson("/api/v1/leave/requests/{$reqId}/approve")
            ->assertOk()
            ->assertJsonPath('data.status', 'approved');

        // Re-establish tenant context (the HTTP request's terminate() cleared the connection GUC).
        $this->forTenant($this->tenant->id);
        $this->assertSame('approved', LeaveRequest::find($reqId)->status);
    }

    public function test_leave_is_isolated_across_tenants(): void
    {
        $type = $this->annualType();
        $employee = Employee::factory()->create();
        $req = app(LeaveService::class)->request($employee->id, $type, '2026-06-01', '2026-06-02', null);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'company_admin'));

        $this->postJson("/api/v1/leave/requests/{$req->id}/approve")->assertNotFound();
    }
}
