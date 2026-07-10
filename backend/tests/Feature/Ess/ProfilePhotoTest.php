<?php

namespace Tests\Feature\Ess;

use App\Domains\Core\Models\Employee;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private Tenant $tenant;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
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

    public function test_staff_uploads_own_profile_photo(): void
    {
        $employee = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($employee));

        $this->postJson('/api/v1/ess/profile-photo', [
            'photo' => UploadedFile::fake()->image('avatar.jpg', 200, 200),
        ])
            ->assertOk()
            ->assertJsonPath('data.photo_url', fn ($url) => is_string($url) && str_contains($url, '/storage/employee-photos/'));

        $this->forTenant($this->tenant->id);
        $path = Employee::find($employee->id)->photo_path;
        $this->assertNotNull($path);
        Storage::disk('public')->assertExists($path);
    }

    public function test_profile_photo_show_returns_current_state(): void
    {
        $employee = Employee::factory()->create(['full_name' => 'Budi Santoso']);
        Sanctum::actingAs($this->staffFor($employee));

        $this->getJson('/api/v1/ess/profile-photo')
            ->assertOk()
            ->assertJsonPath('data.full_name', 'Budi Santoso')
            ->assertJsonPath('data.photo_url', null);
    }

    public function test_non_image_upload_is_rejected(): void
    {
        $employee = Employee::factory()->create();
        Sanctum::actingAs($this->staffFor($employee));

        $this->postJson('/api/v1/ess/profile-photo', [
            'photo' => UploadedFile::fake()->create('notes.pdf', 40, 'application/pdf'),
        ])->assertStatus(422);
    }

    public function test_hr_uploads_photo_for_an_employee(): void
    {
        $employee = Employee::factory()->create();
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->postJson("/api/v1/employees/{$employee->id}/photo", [
            'photo' => UploadedFile::fake()->image('staff.png'),
        ])
            ->assertOk()
            ->assertJsonPath('data.photo_url', fn ($url) => is_string($url) && str_contains($url, '/storage/employee-photos/'));

        $this->forTenant($this->tenant->id);
        Storage::disk('public')->assertExists(Employee::find($employee->id)->photo_path);
    }
}
