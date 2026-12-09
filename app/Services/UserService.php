<?php

namespace App\Services;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Support\Arr;

class UserService
{
    public function create(array $data): User
    {
        $user = new User(Arr::except($data, 'role'));
        $user->role = Role::from($data['role']);
        $user->save();

        return $user;
    }

    public function updateProfile(User $user, array $data): User
    {
        $user->update($data);

        return $user;
    }

    public function updatePassword(User $user, string $password): void
    {
        $user->update(['password' => $password]);

        // keep the current session, sign out everywhere else
        $user->tokens()->whereKeyNot($user->currentAccessToken()->getKey())->delete();
    }
}
