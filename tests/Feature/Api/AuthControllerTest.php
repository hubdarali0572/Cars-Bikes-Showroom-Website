<?php

namespace Tests\Feature\Api;

use App\Models\Role;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_creates_a_token_and_assigns_only_the_default_role(): void
    {
        $defaultRole = Role::create([
            'name' => Permissions::USER_ROLE,
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create([
            'name' => Permissions::SUPERADMIN_ROLE,
            'guard_name' => 'web',
        ]);

        $response = $this->postJson('/api/auth/register', [
            'name' => 'API User',
            'email' => 'api-user@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'role_id' => $adminRole->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.role', Permissions::USER_ROLE)
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->assertDatabaseHas('users', [
            'email' => 'api-user@example.com',
            'role_id' => $defaultRole->id,
        ]);
        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_login_returns_a_token_and_logout_revokes_it(): void
    {
        $role = Role::create([
            'name' => Permissions::USER_ROLE,
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create([
            'email' => 'login@example.com',
            'password' => 'password',
        ]);
        $user->syncAssignedRole($role);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'login@example.com',
            'password' => 'password',
        ]);

        $login->assertOk()->assertJsonPath('success', true);
        $token = $login->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'login@example.com')
            ->assertJsonPath('data.user.role', Permissions::USER_ROLE);

        $this->withToken($token)->postJson('/api/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_registration_validation_uses_the_api_error_shape(): void
    {
        $this->postJson('/api/auth/register', [])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['success', 'message', 'errors']);
    }
}
