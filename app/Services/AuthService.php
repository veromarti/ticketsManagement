<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

class AuthService
{
    public function register(array $data): User
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        Log::channel('security')->info('auth.register', [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => request()->ip(),
        ]);

        return $user;
    }

    public function login(string $email, string $password): array
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            Log::channel('security')->warning('auth.login.failed', [
                'email' => $email,
                'ip' => request()->ip(),
            ]);
            throw new AuthenticationException('Wrong Credentials');
        }

        $token = $user->createToken('api-token')->plainTextToken;

        Log::channel('security')->info('auth.login.success', [
            'user_id' => $user->id,
            'email' => $user->email,
            'ip' => request()->ip(),
        ]);

        return ['user' => $user, 'token' => $token];
    }

    public function logout(User $user): void
    {
        Log::channel('security')->info('auth.logout', [
            'user_id' => $user->id,
            'ip' => request()->ip(),
        ]);

        $user->currentAccessToken()->delete();
    }
}
