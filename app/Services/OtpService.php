<?php

namespace App\Services;

use App\Models\Otp;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    public const OTP_EXPIRY_MINUTES = 2;

    public const MAX_ATTEMPTS = 5;

    public const RESET_TOKEN_EXPIRY_MINUTES = 10;

    public function generate(string $email): string
    {
        $otp = str_pad(
            (string) random_int(0, 9999),
            4,
            '0',
            STR_PAD_LEFT
        );

        Otp::updateOrCreate(
            ['email' => $email],
            [
                'otp' => Hash::make($otp),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::OTP_EXPIRY_MINUTES),
                'verified_at' => null,
                'reset_token_hash' => null,
                'reset_token_expires_at' => null,
            ]
        );

        return $otp;
    }

    public function verifyAndIssueResetToken(string $email, string $otp): string
    {
        $result = DB::transaction(function () use ($email, $otp) {

            $record = Otp::where('email', $email)
                ->lockForUpdate()
                ->first();

            if (! $record || $record->isExpired()) {
                return ['error' => 'Invalid or expired OTP.'];
            }

            if ($record->isVerified()) {
                return ['error' => 'OTP has already been used.'];
            }

            if ($record->attempts >= self::MAX_ATTEMPTS) {
                return ['error' => 'Maximum OTP attempts exceeded.'];
            }

            $record->increment('attempts');

            if (! Hash::check($otp, $record->otp)) {
                return ['error' => 'Invalid OTP.'];
            }

            $resetToken = bin2hex(random_bytes(32));

            $record->update([
                'verified_at' => now(),
                'reset_token_hash' => Hash::make($resetToken),
                'reset_token_expires_at' => now()->addMinutes(self::RESET_TOKEN_EXPIRY_MINUTES),
            ]);

            return ['token' => $resetToken];
        });

        if (isset($result['error'])) {
            throw ValidationException::withMessages([
                'otp' => [$result['error']],
            ]);
        }

        return $result['token'];
    }

    public function validateResetToken(string $email, string $resetToken): Otp
    {
        $record = Otp::where('email', $email)
            ->lockForUpdate()
            ->first();

        if (
            ! $record ||
            ! $record->isVerified() ||
            ! $record->reset_token_hash ||
            ! $record->reset_token_expires_at ||
            $record->reset_token_expires_at->isPast() ||
            ! Hash::check($resetToken, $record->reset_token_hash)
        ) {
            throw ValidationException::withMessages([
                'reset_token' => ['Invalid or expired password reset token.'],
            ]);
        }

        return $record;
    }
}
