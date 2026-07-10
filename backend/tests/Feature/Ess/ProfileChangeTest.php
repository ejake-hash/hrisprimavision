<?php

namespace Tests\Feature\Ess;

use App\Domains\Core\Models\Employee;
use App\Domains\Ess\Models\ProfileChangeRequest;
use App\Domains\Ess\Services\ProfileChangeService;
use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ProfileChangeTest extends TestCase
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

    public function test_approval_applies_only_whitelisted_fields(): void
    {
        $employee = Employee::factory()->create(['phone' => '0800000000', 'nik' => '1111222233334444']);

        $pcr = app(ProfileChangeService::class)->request($employee->id, [
            'phone' => '081234567890',
            'nik' => '9999888877776666', // not allowed → ignored
        ], userId: 1);

        $this->assertSame(['phone' => '081234567890'], $pcr->changes);

        app(ProfileChangeService::class)->approve($pcr->fresh(), userId: 1);

        $employee->refresh();
        $this->assertSame('081234567890', $employee->phone);
        $this->assertSame('1111222233334444', $employee->nik); // unchanged
    }

    public function test_approval_merges_custom_fields_into_bag(): void
    {
        $employee = Employee::factory()->create(['custom_fields' => ['fingerprint_note' => 'keep me']]);

        $pcr = app(ProfileChangeService::class)->request($employee->id, [
            'almamater' => 'Universitas Indonesia',
            'instagram' => '@budi',
            'nickname' => 'ignore me', // not whitelisted → dropped
        ], userId: 1);

        $this->assertSame(['almamater' => 'Universitas Indonesia', 'instagram' => '@budi'], $pcr->changes);

        app(ProfileChangeService::class)->approve($pcr->fresh(), userId: 1);

        $employee->refresh();
        $this->assertSame('keep me', $employee->custom_fields['fingerprint_note']); // preserved
        $this->assertSame('Universitas Indonesia', $employee->custom_fields['almamater']);
        $this->assertSame('@budi', $employee->custom_fields['instagram']);
    }

    public function test_directory_exposes_almamater_and_socials(): void
    {
        $employee = Employee::factory()->create([
            'status' => 'active',
            'custom_fields' => ['almamater' => 'ITB', 'instagram' => '@budi', 'secret' => 'hidden'],
        ]);
        $staff = $this->staffFor($employee);

        Sanctum::actingAs($staff);
        $entry = collect($this->getJson('/api/v1/ess/directory')->assertOk()->json('data'))
            ->firstWhere('id', $employee->id);

        $this->assertSame('ITB', $entry['almamater']);
        $this->assertSame(['instagram' => '@budi'], $entry['social']); // only whitelisted socials, never `secret`
    }

    public function test_employee_submits_and_hr_approves_via_api(): void
    {
        $employee = Employee::factory()->create(['address' => 'Alamat lama']);
        $staff = $this->staffFor($employee);

        Sanctum::actingAs($staff);
        $id = $this->postJson('/api/v1/ess/profile-changes', ['address' => 'Alamat baru No. 10'])
            ->assertStatus(201)->json('data.id');

        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin')); // has employee.update
        $this->postJson("/api/v1/ess/profile-changes/{$id}/approve")->assertOk();

        $this->forTenant($this->tenant->id);
        $this->assertSame('Alamat baru No. 10', Employee::find($employee->id)->address);
        $this->assertSame('approved', ProfileChangeRequest::find($id)->status);
    }

    public function test_reject_does_not_apply_changes(): void
    {
        $employee = Employee::factory()->create(['phone' => '0800000000']);
        $pcr = app(ProfileChangeService::class)->request($employee->id, ['phone' => '081111'], userId: 1);

        app(ProfileChangeService::class)->reject($pcr->fresh(), userId: 1, note: 'Tidak valid');

        $this->assertSame('0800000000', Employee::find($employee->id)->phone);
        $this->assertSame('rejected', $pcr->fresh()->status);
    }

    public function test_change_isolated_across_tenants(): void
    {
        $employee = Employee::factory()->create();
        $pcr = app(ProfileChangeService::class)->request($employee->id, ['phone' => '081'], userId: 1);

        $tenantB = $this->newTenant();
        Sanctum::actingAs($this->newUser($tenantB, 'hr_admin'));
        $this->postJson("/api/v1/ess/profile-changes/{$pcr->id}/approve")->assertNotFound();
    }
}
