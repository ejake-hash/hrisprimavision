<?php

namespace Tests\Feature\Engagement;

use App\Domains\Core\Models\Employee;
use App\Domains\Engagement\Models\Announcement;
use App\Domains\Engagement\Models\DocumentSignature;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class EngagementTest extends TestCase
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

    public function test_published_announcement_is_visible_to_employees_and_notifies(): void
    {
        $employee = Employee::factory()->create();
        $staff = $this->staffFor($employee);

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin')); // engagement.manage
        $this->postJson('/api/v1/engagement/announcements', ['title' => 'Libur Nasional', 'body' => 'Kantor tutup 17 Agustus.'])
            ->assertStatus(201);

        // Employee sees the published announcement + got a notification.
        Sanctum::actingAs($staff);
        $this->getJson('/api/v1/engagement/announcements')->assertOk()->assertJsonCount(1, 'data');

        $this->forTenant($this->tenant->id);
        $this->assertDatabaseHas('notifications', ['user_id' => $staff->id, 'type' => 'announcement.published']);
    }

    public function test_draft_announcement_hidden_from_employees(): void
    {
        Announcement::create(['title' => 'Draft', 'body' => '...', 'published_at' => null]);
        $employee = Employee::factory()->create();

        Sanctum::actingAs($this->staffFor($employee));
        $this->getJson('/api/v1/engagement/announcements')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_employee_signs_their_document(): void
    {
        $employee = Employee::factory()->create();
        $staff = $this->staffFor($employee);

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));
        $id = $this->postJson('/api/v1/engagement/signatures', ['employee_id' => $employee->id, 'title' => 'Kontrak PKWT'])
            ->assertStatus(201)->json('data.id');

        Sanctum::actingAs($staff);
        $this->postJson("/api/v1/engagement/signatures/{$id}/sign", ['signer_name' => $employee->full_name])
            ->assertOk()->assertJsonPath('data.status', 'signed');
    }

    public function test_cannot_sign_someone_elses_document(): void
    {
        $employee = Employee::factory()->create();
        $sig = DocumentSignature::create(['employee_id' => $employee->id, 'title' => 'Rahasia']);

        $other = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($other));
        $this->postJson("/api/v1/engagement/signatures/{$sig->id}/sign", ['signer_name' => 'X'])->assertForbidden();
    }

    public function test_engagement_isolated_across_tenants(): void
    {
        $a = Announcement::create(['title' => 'A', 'body' => 'x', 'published_at' => now()]);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->postJson("/api/v1/engagement/announcements/{$a->id}/publish")->assertNotFound();
    }
}
