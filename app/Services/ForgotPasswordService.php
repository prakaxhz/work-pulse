<?php

namespace App\Services;

use App\Jobs\SendEmailJob;
use App\Mail\ResetPasswordOtpMail;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class ForgotPasswordService
{
    public function __construct(
        protected OtpService $otpService
    ) {}

    public function forgotPassword(string $email): void
    {
        $user = $this->getEligibleUser($email);

        $otp = $this->otpService->generate($email);

        SendEmailJob::dispatch(
            $email,
            new ResetPasswordOtpMail($otp, $user->name, OtpService::OTP_EXPIRY_MINUTES)
        );
    }

    public function verifyOtp(string $email, string $otp): string
    {
        $this->getEligibleUser($email);

        return $this->otpService->verifyAndIssueResetToken(
            $email,
            $otp
        );
    }

    public function resendOtp(string $email): void
    {
        $user = $this->getEligibleUser($email);

        $otp = $this->otpService->generate($email);

        SendEmailJob::dispatch(
            $email,
            new ResetPasswordOtpMail($otp, $user->name, OtpService::OTP_EXPIRY_MINUTES)
        );
    }

    public function resetPassword(
        string $email,
        string $resetToken,
        string $password,
    ): void {

        $user = $this->getEligibleUser($email);

        DB::transaction(function () use ($user, $email, $resetToken, $password) {

            $otpRecord = $this->otpService->validateResetToken(
                $email,
                $resetToken
            );

            $user->password = Hash::make($password);
            $user->save();

            $otpRecord->delete();

            $user->tokens()->delete();
        });
    }

    private function getEligibleUser(string $email): User
    {
        $user = User::where('email', $email)->first();

        if (! $user || ! $user->isVerified() || ! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => [
                    'Unable to process this password reset request.',
                ],
            ]);
        }

        return $user;
    }
}
