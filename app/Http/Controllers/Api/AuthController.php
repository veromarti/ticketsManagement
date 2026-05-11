<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Services\AuthService;
use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(private readonly AuthService $authService) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        $user = $this->authService->register($request->validated());

        return ApiResponse::success(
            data: ['user' => $user],
            message: 'User registrered successfully',
            status: 201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $result = $this->authService->login(
                $request->validated('email'),
                $request->validated('password'),
            );
        } catch (AuthenticationException $e) {
            return ApiResponse::error($e->getMessage(), status: 401);
        }

        return ApiResponse::success(
            data: [
                'user'  => $result['user'],
                'token' => $result['token'],
            ],
            message: 'Login Successfully'
        );
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(['user' => $request->user()]);
    }

    public function logout(Request $request): JsonResponse
    {
        $this->authService->logout($request->user());
        return ApiResponse::success(message: 'Logout Successfully');
    }
}