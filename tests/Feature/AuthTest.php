<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private array $registration = [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    public function test_register_creates_a_regular_user_and_returns_a_token(): void
    {
        $response = $this->postJson('/api/auth/register', $this->registration);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'jane@example.com')
            ->assertJsonPath('data.user.role', 'USER')
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonStructure(['data' => ['token', 'expires_at', 'user' => ['id', 'name', 'email', 'role']]]);
    }

    public function test_register_cannot_create_an_admin(): void
    {
        $this->postJson('/api/auth/register', $this->registration + ['role' => 'ADMIN'])->assertCreated();

        $this->assertSame(Role::User, User::where('email', 'jane@example.com')->first()->role);
    }

    public function test_register_validation_errors_use_the_standard_envelope(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $this->postJson('/api/auth/register', ['email' => 'jane@example.com', 'password' => 'short'])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_login_returns_a_token_with_an_expiry(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);

        $response = $this->postJson('/api/auth/login', ['email' => 'JANE@example.com', 'password' => 'secret123']);

        $response->assertOk()->assertJsonPath('data.user.id', $user->id);
        // Django validates the same token and relies on expires_at.
        $this->assertNotNull(PersonalAccessToken::first()->expires_at);
    }

    public function test_login_with_wrong_password_is_401(): void
    {
        User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);

        $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong-pass1'])
            ->assertUnauthorized()
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid email or password.');
    }

    public function test_login_is_rate_limited_per_email(): void
    {
        User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong-pass1'])
                ->assertUnauthorized();
        }

        $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'secret123'])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    public function test_api_responses_include_security_headers(): void
    {
        $this->getJson('/api/auth/me')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY');
    }

    public function test_me_requires_a_token(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized()->assertJsonPath('success', false);
    }

    public function test_logout_revokes_the_token(): void
    {
        User::factory()->create(['email' => 'jane@example.com', 'password' => 'secret123']);
        $token = $this->postJson('/api/auth/login', ['email' => 'jane@example.com', 'password' => 'secret123'])
            ->json('data.token');

        $this->withToken($token)->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.email', 'jane@example.com');
        $this->withToken($token)->postJson('/api/auth/logout')->assertOk();

        $this->assertSame(0, PersonalAccessToken::count());
    }
}
