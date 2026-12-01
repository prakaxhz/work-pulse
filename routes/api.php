<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\DropdownController;
use App\Http\Controllers\Api\EventController;
use App\Http\Controllers\Api\ForgotPasswordController;
use App\Http\Controllers\Api\LeaveController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::post('forgot-password', [ForgotPasswordController::class, 'forgotPassword'])->middleware('throttle:3,1');
Route::post('verify-otp', [ForgotPasswordController::class, 'verifyOtp'])->middleware('throttle:5,1');
Route::post('resend-otp', [ForgotPasswordController::class, 'resendOtp'])->middleware('throttle:3,1');
Route::post('reset-password', [ForgotPasswordController::class, 'resetPassword'])->middleware('throttle:5,1');

Route::get('roles', [DropdownController::class, 'roles']);
Route::get('status', [DropdownController::class, 'status']);

Route::middleware('auth:sanctum')->group(function () {

    Route::post('logout', [AuthController::class, 'logout']);

    Route::patch('change-password', [AuthController::class, 'changePassword']);

    Route::get('profile', [UserController::class, 'profile']);
    Route::patch('profile-update', [UserController::class, 'updateProfile']);

    Route::get('events', [EventController::class, 'index']);
    Route::get('events/{event}', [EventController::class, 'show']);

    Route::middleware('admin')->group(function () {
        Route::get('users', [UserController::class, 'index']);
        Route::post('users', [UserController::class, 'store']);
        Route::get('users/{user}', [UserController::class, 'show']);
        Route::patch('users/{user}/status', [UserController::class, 'updateStatus']);

        Route::post('events', [EventController::class, 'store']);
        Route::patch('events/{event}', [EventController::class, 'update']);
        Route::delete('events/{event}', [EventController::class, 'destroy']);
    });

    Route::prefix('leaves')->group(function () {
        Route::get('/', [LeaveController::class, 'index']);
        Route::post('/', [LeaveController::class, 'store']);
        Route::get('/{leave}', [LeaveController::class, 'show']);
        Route::patch('/{leave}', [LeaveController::class, 'update']);
        Route::patch('/{leave}/cancel', [LeaveController::class, 'cancel']);
        Route::patch('/{leave}/approve', [LeaveController::class, 'approve']);
        Route::patch('/{leave}/reject', [LeaveController::class, 'reject']);
        Route::delete('/{leave}', [LeaveController::class, 'destroy']);
    });
});
