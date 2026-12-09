<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class UserTest extends TestCase
{
    use RefreshDatabase;

    private array $account = [
        'name' => 'Maria Borg',
        'email' => 'Maria@Example.com',
        'password' => 'secret123',
        'password_confirmation' => 'secret123',
    ];

    public function test_admin_can_create_another_admin(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/users', $this->account + ['role' => 'ADMIN'])
            ->assertCreated()
            ->assertJsonPath('message', 'Admin account created.')
            ->assertJsonPath('data.email', 'maria@example.com')
            ->assertJsonPath('data.role', 'ADMIN')
            ->assertJsonMissingPath('data.password');

        $this->assertSame(Role::Admin, User::where('email', 'maria@example.com')->first()->role);

        $this->postJson('/api/auth/login', ['email' => 'maria@example.com', 'password' => 'secret123'])
            ->assertOk()
            ->assertJsonPath('data.user.role', 'ADMIN');
    }

    public function test_admin_can_create_a_regular_user(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/users', $this->account + ['role' => 'USER'])
            ->assertCreated()
            ->assertJsonPath('data.role', 'USER');
    }

    public function test_regular_user_cannot_create_accounts(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->postJson('/api/users', $this->account + ['role' => 'ADMIN'])->assertForbidden();

        $this->assertDatabaseMissing('users', ['email' => 'maria@example.com']);
    }

    public function test_create_user_validates_role_email_and_password(): void
    {
        Sanctum::actingAs(User::factory()->admin()->create());
        User::factory()->create(['email' => 'maria@example.com']);

        $this->postJson('/api/users', [
            'name' => 'Maria Borg',
            'email' => 'maria@example.com',
            'password' => 'short',
            'role' => 'OWNER',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email', 'password', 'role']);
    }
}
