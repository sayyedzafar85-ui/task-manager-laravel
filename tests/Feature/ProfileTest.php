<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_updates_their_name_and_email(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', ['name' => 'John Camilleri', 'email' => 'JOHN.C@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Profile updated.')
            ->assertJsonPath('data.name', 'John Camilleri')
            ->assertJsonPath('data.email', 'john.c@example.com');
    }

    public function test_admin_can_update_their_profile_too(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->putJson('/api/profile', ['name' => 'Head Admin', 'email' => $admin->email])
            ->assertOk()
            ->assertJsonPath('data.name', 'Head Admin')
            ->assertJsonPath('data.role', 'ADMIN');
    }

    public function test_profile_update_cannot_change_the_role(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);

        $this->putJson('/api/profile', ['name' => $user->name, 'email' => $user->email, 'role' => 'ADMIN'])
            ->assertOk()
            ->assertJsonPath('data.role', 'USER');

        $this->assertSame(Role::User, $user->fresh()->role);
    }

    public function test_email_must_stay_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        Sanctum::actingAs(User::factory()->create());

        $this->putJson('/api/profile', ['name' => 'John', 'email' => 'taken@example.com'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('email');
    }

    public function test_password_change_needs_the_current_password(): void
    {
        Sanctum::actingAs(User::factory()->create(['password' => 'secret123']));

        $this->putJson('/api/profile/password', [
            'current_password' => 'wrong-pass1',
            'password' => 'newpass456',
            'password_confirmation' => 'newpass456',
        ])
            ->assertStatus(422)
            ->assertJsonPath('errors.current_password.0', 'Your current password is incorrect.');
    }

    public function test_password_change_signs_out_other_devices(): void
    {
        $user = User::factory()->create(['password' => 'secret123']);
        $current = $user->createToken('laptop')->plainTextToken;
        $user->createToken('phone');

        $this->withToken($current)
            ->putJson('/api/profile/password', [
                'current_password' => 'secret123',
                'password' => 'newpass456',
                'password_confirmation' => 'newpass456',
            ])
            ->assertOk();

        $this->assertTrue(Hash::check('newpass456', $user->fresh()->password));
        $this->assertSame(['laptop'], $user->tokens()->pluck('name')->all());
    }

    public function test_new_password_must_differ_from_the_current_one(): void
    {
        Sanctum::actingAs(User::factory()->create(['password' => 'secret123']));

        $this->putJson('/api/profile/password', [
            'current_password' => 'secret123',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('password');
    }
}
