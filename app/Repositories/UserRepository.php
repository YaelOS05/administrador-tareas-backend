<?php

namespace App\Repositories;

use App\DTOs\UserData;
use App\Models\User;

class UserRepository
{
    public function create(UserData $data): User
    {
        return User::query()->create($data->toArray());
    }

    public function findByEmail(string $email): ?User
    {
        return User::query()->where('email', $email)->first();
    }
}
