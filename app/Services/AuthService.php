<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;

class AuthService
{
    /**
     * @param  array<string, mixed>  $credentials
     * @return array{user: User, token: string}
     */
    public function login(array $credentials, ?string $fcmToken = null): array
    {
        $user = User::where('email', $credentials['email'])
            ->first();

        if (
            ! $user ||
            ! Hash::check($credentials['password'], $user->password)
        ) {
            throw ValidationException::withMessages([
                'email' => ['Invalid email or password.'],
            ]);
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => ['Your account is inactive. Please contact administrator.'],
            ]);
        }

        $token = $user->createToken('Auth-Token')->plainTextToken;

        if ($fcmToken !== null) {
            DeviceToken::query()->updateOrCreate(
                ['token' => $fcmToken],
                ['user_id' => $user->id]
            );
        }

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function logout(User $user, ?string $fcmToken = null): void
    {
        $token = $user->currentAccessToken();
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($fcmToken !== null) {
            $user->deviceTokens()
                ->where('token', $fcmToken)
                ->delete();
        }
    }

    public function changePassword(
        User $user,
        string $currentPassword,
        string $newPassword
    ): void {

        if (! Hash::check($currentPassword, $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [
                    'The current password is incorrect.',
                ],
            ]);
        }

        DB::transaction(function () use ($user, $newPassword) {

            $user->update([
                'password' => $newPassword,
            ]);

            // $currentToken = $user->currentAccessToken();

            // if ($currentToken instanceof PersonalAccessToken) {
            //     $user->tokens()
            //         ->where('id', '!=', $currentToken->getKey())
            //         ->delete();
            // } else {
            //     $user->tokens()->delete();
            // }
        });
    }
}
