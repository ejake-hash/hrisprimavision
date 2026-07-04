<?php

namespace Tests\Feature\Performance;

use App\Domains\Core\Models\Employee;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Performance\Models\PerformanceReview;
use App\Domains\Performance\Models\ReviewCycle;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class PerformanceTest extends TestCase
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

    public function test_hr_creates_cycle_and_employee_sets_own_goal(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $cycleId = $this->postJson('/api/v1/performance/cycles', ['name' => '2026 Tahunan', 'type' => 'annual'])
            ->assertStatus(201)->json('data.id');

        $this->forTenant($this->tenant->id); // HTTP terminate() cleared the connection GUC
        $employee = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($employee));
        $goalId = $this->postJson('/api/v1/performance/goals', ['title' => 'Naikkan NPS 10%', 'type' => 'kpi', 'cycle_id' => $cycleId])
            ->assertStatus(201)->json('data.id');

        // Employee updates their own goal progress.
        $this->putJson("/api/v1/performance/goals/{$goalId}", ['progress' => 40])
            ->assertOk()->assertJsonPath('data.progress', '40.00');
    }

    public function test_reviewer_upserts_and_submits_review_notifying_employee(): void
    {
        $cycle = ReviewCycle::create(['name' => 'Q3', 'type' => 'quarterly', 'status' => 'active']);
        $employee = Employee::factory()->create();
        $staff = $this->staffFor($employee);

        Sanctum::actingAs($this->newUser($this->tenant, 'manager')); // holds performance.review
        $this->postJson('/api/v1/performance/reviews', [
            'employee_id' => $employee->id, 'cycle_id' => $cycle->id, 'rating' => 4.5, 'box9' => 'high-high', 'comments' => 'Kuat',
        ])->assertStatus(201);

        $this->forTenant($this->tenant->id); // HTTP terminate() cleared the connection GUC
        $review = PerformanceReview::where('employee_id', $employee->id)->firstOrFail();
        $this->postJson("/api/v1/performance/reviews/{$review->id}/submit")->assertOk()->assertJsonPath('data.status', 'submitted');

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $staff->id, 'type' => 'review.submitted']);
    }

    public function test_submit_requires_rating(): void
    {
        $cycle = ReviewCycle::create(['name' => 'Q4', 'status' => 'active']);
        $employee = Employee::factory()->create();
        $review = PerformanceReview::create(['employee_id' => $employee->id, 'cycle_id' => $cycle->id, 'status' => 'draft']);

        Sanctum::actingAs($this->newUser($this->tenant, 'manager'));
        $this->postJson("/api/v1/performance/reviews/{$review->id}/submit")->assertStatus(422);
    }

    public function test_employee_cannot_create_cycle(): void
    {
        $employee = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($employee));
        $this->postJson('/api/v1/performance/cycles', ['name' => 'X'])->assertForbidden();
    }

    public function test_performance_isolated_across_tenants(): void
    {
        $cycle = ReviewCycle::create(['name' => 'A', 'status' => 'active']);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->putJson("/api/v1/performance/cycles/{$cycle->id}", ['status' => 'closed'])->assertNotFound();
    }
}
