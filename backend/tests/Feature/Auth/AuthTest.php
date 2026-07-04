<?php

namespace Tests\Feature\Auth;

use App\Domains\Identity\Actions\ProvisionTenantRoles;
use App\Domains\Tenancy\Models\Tenant;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->asSuperAdmin();
        $tenant = Tenant::create(['name' => 'Acme', 'status' => 'active']);
        (new ProvisionTenantRoles)($tenant->id);

        $this->forTenant($tenant->id);
        $user = User::create([
            'tenant_id' => $tenant->id,
            'name' => 'Admin',
            'email' => 'admin@acme.test',
            'password' => 'password',
            'status' => 'active',
        ]);
        $user->assignRole('company_admin');

        $this->clearTenantContext();
    }

    public function test_user_can_login_and_receives_token_roles_permissions(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@acme.test',
            'password' => 'password',
        ]);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'email', 'is_super_admin'], 'roles', 'permissions']);

        $this->assertNotEmpty($response->json('token'));
        $this->assertContains('company_admin', $response->json('roles'));
        $this->assertContains('payroll.run', $response->json('permissions'));
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@acme.test',
            'password' => 'wrong-password',
        ])->assertStatus(422);
    }

    public function test_me_requires_authentication(): void
    {
        $this->getJson('/api/v1/auth/me')->assertStatus(401);
    }

    public function test_me_returns_the_authenticated_user(): void
    {
        $token = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@acme.test',
            'password' => 'password',
        ])->json('token');

        $this->getJson('/api/v1/auth/me', ['Authorization' => "Bearer {$token}"])
            ->assertOk()
            ->assertJsonPath('user.email', 'admin@acme.test');
    }
}
