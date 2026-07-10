<?php

namespace Tests\Feature\Identity;

use App\Domains\Tenancy\Models\Tenant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class RoleManagementTest extends TestCase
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

    public function test_admin_can_create_update_and_delete_a_role(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        // Create
        $roleId = $this->postJson('/api/v1/roles', [
            'name' => 'finance_lead',
            'permissions' => ['payroll.approve'],
        ])->assertStatus(201)
            ->assertJsonPath('data.name', 'finance_lead')
            ->assertJsonPath('data.permissions', ['payroll.approve'])
            ->json('data.id');

        // Update permissions
        $this->putJson("/api/v1/roles/{$roleId}", ['permissions' => ['payroll.approve', 'payroll.lock']])
            ->assertOk()
            ->assertJsonPath('data.permissions', ['payroll.approve', 'payroll.lock']);

        // Delete (not assigned)
        $this->deleteJson("/api/v1/roles/{$roleId}")->assertOk();
        $this->forTenant($this->tenant->id);
        $this->assertDatabaseMissing('roles', ['id' => $roleId]);
    }

    public function test_permission_catalog_is_grouped(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));

        $this->getJson('/api/v1/permissions')
            ->assertOk()
            ->assertJsonPath('data.0.key', 'employee')
            ->assertJsonStructure(['data' => [['key', 'label', 'items' => [['name', 'label']]]]]);
    }

    public function test_protected_roles_cannot_be_deleted(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));
        $roles = $this->getJson('/api/v1/roles')->json('data');
        $employee = collect($roles)->firstWhere('name', 'employee');

        $this->assertTrue($employee['protected']);
        $this->deleteJson("/api/v1/roles/{$employee['id']}")->assertStatus(422);
    }

    public function test_role_in_use_cannot_be_deleted(): void
    {
        $admin = $this->newUser($this->tenant, 'company_admin');
        Sanctum::actingAs($admin);

        $roleId = $this->postJson('/api/v1/roles', ['name' => 'auditor', 'permissions' => ['audit.view']])->json('data.id');

        // Assign the new role to a user, then deletion must be blocked.
        $target = $this->newUser($this->tenant, 'employee');
        $this->putJson("/api/v1/users/{$target->id}/roles", ['roles' => ['employee', 'auditor']])->assertOk();

        $this->deleteJson("/api/v1/roles/{$roleId}")->assertStatus(422);
    }

    public function test_role_manage_permission_is_required_to_mutate(): void
    {
        // hr_admin has user.manage (can list) but NOT role.manage (cannot create/edit/delete).
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        $this->getJson('/api/v1/roles')->assertOk();               // user.manage → list allowed
        $this->getJson('/api/v1/permissions')->assertForbidden();  // needs role.manage
        $this->postJson('/api/v1/roles', ['name' => 'x_role', 'permissions' => []])->assertForbidden();
    }

    public function test_role_names_are_unique_per_tenant(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'company_admin'));
        $this->postJson('/api/v1/roles', ['name' => 'finance', 'permissions' => []])
            ->assertStatus(422); // 'finance' already exists as a default role
    }

    public function test_hr_has_no_financial_or_warehouse_access(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'hr_admin'));

        // Finance surfaces are forbidden to HR.
        $this->getJson('/api/v1/payroll/loans')->assertForbidden();          // loan.approve/payroll.view
        $this->getJson('/api/v1/warehouse/warehouses')->assertForbidden();   // warehouse.view
        $this->getJson('/api/v1/reporting/payroll-cost')->assertForbidden(); // payroll.view (re-gated)

        // People/reporting surfaces remain available to HR.
        $this->getJson('/api/v1/reporting/headcount')->assertOk();           // report.view
        $this->getJson('/api/v1/employees')->assertOk();                     // employee.view
    }

    public function test_finance_and_ga_access_their_domains(): void
    {
        Sanctum::actingAs($this->newUser($this->tenant, 'finance'));
        $this->getJson('/api/v1/payroll/loans')->assertOk();
        $this->getJson('/api/v1/reporting/payroll-cost')->assertOk();
        $this->getJson('/api/v1/warehouse/warehouses')->assertOk();          // warehouse.view for payment context

        Sanctum::actingAs($this->newUser($this->tenant, 'ga'));
        $this->getJson('/api/v1/warehouse/warehouses')->assertOk();          // warehouse.view/manage
        $this->getJson('/api/v1/payroll/loans')->assertForbidden();          // no finance access
    }
}
