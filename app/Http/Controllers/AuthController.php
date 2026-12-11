<?php

namespace App\Http\Controllers;

use App\DTOs\UserData;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuthServiceI;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class AuthController extends Controller
{
    public function __construct(private readonly AuthServiceI $auth) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $session = $this->auth->register(UserData::fromValidated($request->validated()));

        return $this->sessionResponse($session, Response::HTTP_CREATED);
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $session = $this->auth->login($request->validated('email'), $request->validated('password'));

        return $this->sessionResponse($session, Response::HTTP_OK);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $this->auth->logout($request->user());

        return response()->noContent();
    }

    /**
     * @param  array{user: User, token: string}  $session
     */
    private function sessionResponse(array $session, int $status): JsonResponse
    {
        return response()->json([
            'user' => new UserResource($session['user']),
            'token' => $session['token'],
            'token_type' => 'Bearer',
        ], $status);
    }
}
