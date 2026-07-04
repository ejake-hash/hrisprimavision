<?php

namespace Tests\Feature\Learning;

use App\Domains\Core\Models\Employee;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Learning\Models\Course;
use App\Domains\Learning\Models\Enrollment;
use App\Domains\Learning\Services\LearningService;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class LearningTest extends TestCase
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

    public function test_completing_a_course_issues_a_certificate(): void
    {
        $course = Course::create(['title' => 'K3 Dasar', 'is_mandatory' => true]);
        $employee = Employee::factory()->create();
        $svc = app(LearningService::class);

        $enrollment = $svc->enroll($course, $employee->id);
        $this->assertEqualsWithDelta(0, (float) $enrollment->progress, 0.01);

        $svc->updateProgress($enrollment, 50);
        $this->assertNull($enrollment->fresh()->completed_at);

        $svc->updateProgress($enrollment->fresh(), 100);
        $done = $enrollment->fresh();
        $this->assertNotNull($done->completed_at);
        $this->assertNotNull($done->certificate_path);
    }

    public function test_employee_enrolls_and_updates_progress_via_api(): void
    {
        $course = Course::create(['title' => 'Onboarding LMS']);
        $employee = Employee::factory()->create();
        $staff = $this->staffFor($employee);

        Sanctum::actingAs($staff);
        $enrollId = $this->postJson('/api/v1/learning/enrollments', ['course_id' => $course->id])
            ->assertStatus(201)->json('data.id');

        $this->putJson("/api/v1/learning/enrollments/{$enrollId}/progress", ['progress' => 75])
            ->assertOk()->assertJsonPath('data.progress', '75.00');
    }

    public function test_employee_cannot_create_course(): void
    {
        $employee = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($employee));
        $this->postJson('/api/v1/learning/courses', ['title' => 'X'])->assertForbidden();
    }

    public function test_cannot_update_another_employees_enrollment(): void
    {
        $course = Course::create(['title' => 'C']);
        $employee = Employee::factory()->create();
        $enrollment = Enrollment::create(['course_id' => $course->id, 'employee_id' => $employee->id, 'progress' => 0]);

        $other = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($other));
        $this->putJson("/api/v1/learning/enrollments/{$enrollment->id}/progress", ['progress' => 50])->assertForbidden();
    }

    public function test_learning_isolated_across_tenants(): void
    {
        $course = Course::create(['title' => 'Secret']);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->postJson("/api/v1/learning/courses/{$course->id}/lessons", ['title' => 'x'])->assertNotFound();
    }
}
