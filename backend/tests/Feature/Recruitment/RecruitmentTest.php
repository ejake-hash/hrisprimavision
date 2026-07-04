<?php

namespace Tests\Feature\Recruitment;

use App\Domains\Core\Models\Employee;
use App\Domains\Recruitment\Models\Application;
use App\Domains\Recruitment\Models\Candidate;
use App\Domains\Recruitment\Models\JobVacancy;
use App\Domains\Recruitment\Services\RecruitmentService;
use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class RecruitmentTest extends TestCase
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

    private function vacancy(): JobVacancy
    {
        return JobVacancy::create(['title' => 'Backend Engineer', 'status' => 'open', 'openings' => 1]);
    }

    public function test_pipeline_apply_move_and_hire_creates_employee_with_onboarding(): void
    {
        $vacancy = $this->vacancy();
        $candidate = Candidate::create(['full_name' => 'Sinta Dewi', 'email' => 'sinta@example.com', 'phone' => '0812']);
        $service = app(RecruitmentService::class);

        $app = $service->apply($vacancy, $candidate);
        $this->assertSame('applied', $app->stage);

        $service->moveStage($app, 'screening');
        $service->moveStage($app, 'interview', 85.0);
        $this->assertSame('interview', $app->fresh()->stage);

        $employee = $service->hire($app->fresh(), ['employee_number' => 'EMP-NEW-1', 'join_date' => '2026-08-01']);

        $this->assertSame('hired', $app->fresh()->stage);
        $this->assertSame($employee->id, $app->fresh()->hired_employee_id);
        $this->assertSame('Sinta Dewi', Employee::find($employee->id)->full_name);
        $this->assertDatabaseHas('employee_checklist_items', ['employee_id' => $employee->id, 'type' => 'onboarding']);
    }

    public function test_cannot_move_a_hired_application(): void
    {
        $vacancy = $this->vacancy();
        $candidate = Candidate::create(['full_name' => 'Andi']);
        $service = app(RecruitmentService::class);
        $app = $service->apply($vacancy, $candidate);
        $service->hire($app, ['employee_number' => 'EMP-NEW-2', 'join_date' => '2026-08-01']);

        $this->expectException(\RuntimeException::class);
        $service->moveStage($app->fresh(), 'screening');
    }

    public function test_kanban_board_groups_by_stage_via_api(): void
    {
        $vacancy = $this->vacancy();
        $c1 = Candidate::create(['full_name' => 'A']);
        $c2 = Candidate::create(['full_name' => 'B']);
        $service = app(RecruitmentService::class);
        $service->apply($vacancy, $c1);
        $service->moveStage($service->apply($vacancy, $c2), 'screening');

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $res = $this->getJson("/api/v1/recruitment/vacancies/{$vacancy->id}/applications")->assertOk();
        $res->assertJsonCount(1, 'board.applied')->assertJsonCount(1, 'board.screening');
    }

    public function test_employee_role_cannot_create_vacancy(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'employee'));
        $this->postJson('/api/v1/recruitment/vacancies', ['title' => 'X'])->assertForbidden();
    }

    public function test_recruitment_isolated_across_tenants(): void
    {
        $vacancy = $this->vacancy();

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->getJson("/api/v1/recruitment/vacancies/{$vacancy->id}/applications")->assertNotFound();
    }
}
