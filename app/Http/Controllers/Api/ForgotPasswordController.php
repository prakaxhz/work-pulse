<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Http\Requests\Auth\ResendOtpRequest;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Http\Requests\Auth\VerifyOtpRequest;
use App\Services\ForgotPasswordService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class ForgotPasswordController extends Controller
{
    protected ForgotPasswordService $forgotPasswordService;

    public function __construct(ForgotPasswordService $forgotPasswordService)
    {
        $this->forgotPasswordService = $forgotPasswordService;
    }

    public function forgotPassword(ForgotPasswordRequest $request): JsonResponse
    {

        $this->forgotPasswordService->forgotPassword($request->validated('email'));

        return response()->json([
            'success' => true,
            'message' => 'OTP sent to email for password reset.',
        ], Response::HTTP_OK);
    }

    public function verifyOtp(VerifyOtpRequest $request): JsonResponse
    {
        $resetToken = $this->forgotPasswordService->verifyOtp(
            $request->validated('email'),
            $request->validated('otp')
        );

        return response()->json([
            'success' => true,
            'message' => 'OTP verified successfully.',
            'data' => [
                'reset_token' => $resetToken,
            ],
        ], Response::HTTP_OK);
    }

    public function resendOtp(ResendOtpRequest $request): JsonResponse
    {
        $this->forgotPasswordService->resendOtp($request->validated('email'));

        return response()->json([
            'success' => true,
            'message' => 'OTP resent successfully.',
        ], Response::HTTP_OK);
    }

    public function resetPassword(ResetPasswordRequest $request): JsonResponse
    {
        $this->forgotPasswordService->resetPassword(
            $request->validated('email'),
            $request->validated('reset_token'),
            $request->validated('password'),
        );

        return response()->json([
            'success' => true,
            'message' => 'Password reset successfully.',
        ], Response::HTTP_OK);
    }
}
