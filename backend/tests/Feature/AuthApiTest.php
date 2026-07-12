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
            'name' => '  Daniel  ',
            'email' => '  DANIEL@EXAMPLE.COM  ',
            'password' => 'StrongPassword1!',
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

    public function test_registration_rejects_a_weak_password(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Daniel',
            'email' => 'daniel@example.com',
            'password' => 'password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('password');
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

    public function test_logout_invalidates_the_current_jwt(): void
    {
        User::factory()->create([
            'email' => 'logout@example.com',
        ]);

        $token = $this->postJson('/api/auth/login', [
            'email' => 'logout@example.com',
            'password' => 'password',
        ])->json('data.authorization.token');

        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();
        $this->withToken($token)->getJson('/api/me')->assertUnauthorized();
    }

    public function test_cors_headers_are_only_returned_for_an_allowed_origin(): void
    {
        $payload = [
            'email' => 'cors@example.com',
            'password' => 'wrong-password',
        ];

        $this->withHeader('Origin', 'http://127.0.0.1:8001')
            ->postJson('/api/auth/login', $payload)
            ->assertHeader('Access-Control-Allow-Origin', 'http://127.0.0.1:8001');

        $this->withHeader('Origin', 'https://untrusted.example')
            ->postJson('/api/auth/login', $payload)
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_repeated_login_attempts_are_rate_limited(): void
    {
        User::factory()->create([
            'email' => 'limited@example.com',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->postJson('/api/auth/login', [
                'email' => 'limited@example.com',
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'limited@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }

    public function test_login_attempts_across_many_accounts_are_also_rate_limited_by_ip(): void
    {
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10']);

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            $this->postJson('/api/auth/login', [
                'email' => "candidate{$attempt}@example.com",
                'password' => 'wrong-password',
            ])->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', [
            'email' => 'candidate21@example.com',
            'password' => 'wrong-password',
        ])->assertTooManyRequests();
    }
}
