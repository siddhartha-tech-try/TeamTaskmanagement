<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class TokenAuthService
{
    /**
     * @return array{token: string, user: User}
     */
    public function login(string $email, string $password, ?string $deviceName = null): array
    {
        $user = User::query()
            ->where('email', $email)
            ->first();

        if (! $user || ! Hash::check($password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        $tokenName = $deviceName ?: sprintf('%s API Token', config('app.name'));

        return [
            'token' => $user->createToken($tokenName)->plainTextToken,
            'user' => $user,
        ];
    }
}
