<?php

namespace App\Services\Impl;

use App\DTOs\UserData;
use App\Models\User;
use App\Repositories\UserRepository;
use App\Services\AuthServiceI;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthServiceImpl implements AuthServiceI
{
    private const TOKEN_NAME = 'auth_token';

    public function __construct(private readonly UserRepository $usersRepository) {}

    /**
     * @return array{user: User, token: string}
     */
    public function register(UserData $data): array
    {
        $user = $this->usersRepository->create($data);

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    /**
     * @return array{user: User, token: string}
     *
     * @throws ValidationException
     */
    public function login(string $email, string $password): array
    {
        $user = $this->usersRepository->findByEmail($email);

        if ($user === null || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Las credenciales proporcionadas son incorrectas.',
            ]);
        }

        return ['user' => $user, 'token' => $this->issueToken($user)];
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()?->delete();
    }

    private function issueToken(User $user): string
    {
        return $user->createToken(self::TOKEN_NAME)->plainTextToken;
    }
}
