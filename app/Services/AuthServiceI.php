<?php

namespace App\Services;

use App\DTOs\UserData;
use App\Models\User;

interface AuthServiceI
{
    /**
     * @return array{user: User, token: string}
     */
    public function register(UserData $data): array;

    /**
     * @return array{user: User, token: string}
     */
    public function login(string $email, string $password): array;

    public function logout(User $user): void;
}
