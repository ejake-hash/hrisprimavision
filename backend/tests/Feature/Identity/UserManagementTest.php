<?php

namespace Tests\Feature\Identity;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    public function test_company_admin_can_create_a_login_account(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        Sanctum::actingAs($admin);
        $response = $this->postJson('/api/v1/users', [
            'name' => 'Siti Karyawan',
            'email' => 'siti@acme.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'roles' => ['employee'],
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.email', 'siti@acme.test')
            ->assertJsonPath('data.roles.0', 'employee');

        $this->forTenant($tenant->id);
        $created = User::where('email', 'siti@acme.test')->first();
        $this->assertNotNull($created);
        $this->assertSame($tenant->id, $created->tenant_id);
        $this->assertTrue($created->hasRole('employee'));
    }

    public function test_created_account_can_log_in(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/users', [
            'name' => 'Budi',
            'email' => 'budi@acme.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(201);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'budi@acme.test',
            'password' => 'rahasia123',
        ])->assertOk()->assertJsonStructure(['token']);
    }

    public function test_account_can_link_to_an_employee(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        $this->forTenant($tenant->id);
        $employee = \App\Domains\Core\Models\Employee::factory()->create(['tenant_id' => $tenant->id]);

        Sanctum::actingAs($admin);
        $this->postJson('/api/v1/users', [
            'name' => 'Linked',
            'email' => 'linked@acme.test',
            'employee_id' => $employee->id,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(201)->assertJsonPath('data.employee.id', $employee->id);
    }

    public function test_employee_role_cannot_manage_users(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $staff = $this->newUser($tenant, 'employee');

        Sanctum::actingAs($staff);
        $this->postJson('/api/v1/users', [
            'name' => 'X',
            'email' => 'x@acme.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(403);

        $this->getJson('/api/v1/users')->assertStatus(403);
    }

    public function test_hr_admin_can_create_but_not_assign_roles(): void
    {
        // hr_admin holds user.manage but NOT role.manage.
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $hr = $this->newUser($tenant, 'hr_admin');

        Sanctum::actingAs($hr);
        // Creating an account without roles is allowed.
        $this->postJson('/api/v1/users', [
            'name' => 'NoRole',
            'email' => 'norole@acme.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertStatus(201);

        // Creating with roles is rejected (role.manage required).
        $this->postJson('/api/v1/users', [
            'name' => 'WithRole',
            'email' => 'withrole@acme.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'roles' => ['manager'],
        ])->assertStatus(403);
    }

    public function test_company_admin_can_sync_roles(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        $this->forTenant($tenant->id);
        $target = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Target',
            'email' => 'target@acme.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $target->assignRole('employee');

        Sanctum::actingAs($admin);
        $this->putJson("/api/v1/users/{$target->id}/roles", ['roles' => ['manager']])
            ->assertOk()
            ->assertJsonPath('data.roles.0', 'manager');

        $this->forTenant($tenant->id);
        $this->assertTrue($target->fresh()->hasRole('manager'));
        $this->assertFalse($target->fresh()->hasRole('employee'));
    }

    public function test_admin_can_reset_password(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        $this->forTenant($tenant->id);
        $target = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Target',
            'email' => 'reset@acme.test',
            'password' => 'oldpassword',
            'status' => 'active',
        ]);

        Sanctum::actingAs($admin);
        $this->postJson("/api/v1/users/{$target->id}/reset-password", [
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'reset@acme.test',
            'password' => 'newpassword1',
        ])->assertOk();
    }

    public function test_admin_can_disable_an_account_blocking_login(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        $this->forTenant($tenant->id);
        $target = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Target',
            'email' => 'disable@acme.test',
            'password' => 'password',
            'status' => 'active',
        ]);

        Sanctum::actingAs($admin);
        $this->putJson("/api/v1/users/{$target->id}", ['status' => 'disabled'])
            ->assertOk()
            ->assertJsonPath('data.status', 'disabled');

        // A disabled account is rejected at login.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'disable@acme.test',
            'password' => 'password',
        ])->assertStatus(422);
    }

    public function test_cannot_manage_users_from_another_tenant(): void
    {
        $this->seedPermissions();
        $tenantA = $this->newTenant();
        $adminA = $this->newUser($tenantA, 'company_admin');
        $tenantB = $this->newTenant();
        $userB = $this->newUser($tenantB, 'employee');

        Sanctum::actingAs($adminA);
        $this->getJson("/api/v1/users/{$userB->id}")->assertStatus(404);
        $this->putJson("/api/v1/users/{$userB->id}", ['status' => 'disabled'])->assertStatus(404);
        $this->postJson("/api/v1/users/{$userB->id}/reset-password", [
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertStatus(404);
    }

    public function test_index_only_lists_current_tenant_users(): void
    {
        $this->seedPermissions();
        $tenantA = $this->newTenant();
        $adminA = $this->newUser($tenantA, 'company_admin');
        $tenantB = $this->newTenant();
        $this->newUser($tenantB, 'employee');

        Sanctum::actingAs($adminA);
        $emails = collect($this->getJson('/api/v1/users')->assertOk()->json('data'))
            ->pluck('tenant_id')
            ->unique()
            ->values();

        $this->assertEquals([$tenantA->id], $emails->all());
    }

    public function test_roles_endpoint_lists_tenant_roles_with_access(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        Sanctum::actingAs($admin);
        $data = $this->getJson('/api/v1/roles')->assertOk()->json('data');

        $names = collect($data)->pluck('name');
        $this->assertContains('company_admin', $names);
        $this->assertContains('employee', $names);

        $employee = collect($data)->firstWhere('name', 'employee');
        $this->assertContains('attendance.clock', $employee['permissions']);
    }

    public function test_duplicate_email_within_tenant_is_rejected(): void
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $admin = $this->newUser($tenant, 'company_admin');

        Sanctum::actingAs($admin);
        $payload = [
            'name' => 'Dup',
            'email' => 'dup@acme.test',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ];
        $this->postJson('/api/v1/users', $payload)->assertStatus(201);
        $this->postJson('/api/v1/users', $payload)->assertStatus(422);
    }
}
