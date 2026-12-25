<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedBaseline();
    }

    public function test_admin_can_login_and_retrieve_profile(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@scarlet.local',
            'password' => 'Admin@12345',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.email', 'admin@scarlet.local')
            ->assertJsonStructure(['data' => ['token', 'user', 'permissions', 'roles']]);
        $this->assertNotEmpty($response->json('data.token'));

        $this->withToken($response->json('data.token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.user.email', 'admin@scarlet.local');

        $this->withToken($response->json('data.token'))
            ->postJson('/api/v1/auth/logout')
            ->assertOk();
    }

    public function test_invalid_credentials_are_rejected_and_logged(): void
    {
        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@scarlet.local',
            'password' => 'wrong-password',
        ])->assertStatus(422);

        $this->assertDatabaseHas('login_attempts', [
            'email' => 'admin@scarlet.local',
            'successful' => false,
        ]);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $admin = User::where('email', 'admin@scarlet.local')->firstOrFail();
        $admin->update(['status' => 'suspended']);

        $this->postJson('/api/v1/auth/login', [
            'email' => 'admin@scarlet.local',
            'password' => 'Admin@12345',
        ])->assertStatus(422);
    }

    public function test_protected_endpoint_requires_authentication(): void
    {
        $this->getJson('/api/v1/dashboard')->assertUnauthorized();
    }
}
