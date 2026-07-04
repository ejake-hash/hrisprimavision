<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\CreatesTenants;
use Tests\TestCase;

class ChangePasswordTest extends TestCase
{
    use CreatesTenants, RefreshDatabase;

    private function makeUser(): User
    {
        $this->seedPermissions();
        $tenant = $this->newTenant();
        $this->forTenant($tenant->id);

        return User::create([
            'tenant_id' => $tenant->id,
            'name' => 'User',
            'email' => 'user@acme.test',
            'password' => 'oldpassword',
            'status' => 'active',
        ]);
    }

    public function test_user_can_change_own_password(): void
    {
        $user = $this->makeUser();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertOk();

        // The new password now works and the old one does not.
        $this->postJson('/api/v1/auth/login', [
            'email' => 'user@acme.test',
            'password' => 'newpassword1',
        ])->assertOk();

        $this->postJson('/api/v1/auth/login', [
            'email' => 'user@acme.test',
            'password' => 'oldpassword',
        ])->assertStatus(422);
    }

    public function test_change_password_rejects_wrong_current_password(): void
    {
        $user = $this->makeUser();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'wrongpassword',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertStatus(422)->assertJsonValidationErrors('current_password');
    }

    public function test_change_password_requires_confirmation_match(): void
    {
        $user = $this->makeUser();

        Sanctum::actingAs($user);
        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword',
            'password' => 'newpassword1',
            'password_confirmation' => 'mismatch99',
        ])->assertStatus(422)->assertJsonValidationErrors('password');
    }

    public function test_change_password_requires_authentication(): void
    {
        $this->postJson('/api/v1/auth/change-password', [
            'current_password' => 'oldpassword',
            'password' => 'newpassword1',
            'password_confirmation' => 'newpassword1',
        ])->assertStatus(401);
    }
}
