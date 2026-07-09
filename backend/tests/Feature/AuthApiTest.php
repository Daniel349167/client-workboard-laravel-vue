<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_register_and_receive_jwt(): void
    {
        $response = $this->postJson('/api/auth/register', [
            'name' => 'Daniel',
            'email' => 'daniel@example.com',
            'password' => 'password',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.user.email', 'daniel@example.com')
            ->assertJsonStructure([
                'data' => [
                    'user' => ['id', 'name', 'email'],
                    'authorization' => ['token', 'type', 'expires_in'],
                ],
            ]);
    }

    public function test_user_can_login_and_retrieve_profile(): void
    {
        User::factory()->create([
            'email' => 'demo@example.com',
        ]);

        $login = $this->postJson('/api/auth/login', [
            'email' => 'demo@example.com',
            'password' => 'password',
        ]);

        $token = $login->json('data.authorization.token');

        $this->withToken($token)
            ->getJson('/api/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'demo@example.com');
    }

    public function test_invalid_credentials_return_unauthorized(): void
    {
        User::factory()->create([
            'email' => 'demo@example.com',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'demo@example.com',
            'password' => 'bad-password',
        ])->assertUnauthorized();
    }
}
