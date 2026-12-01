<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\UpdateProfileRequest;
use App\Http\Requests\User\UserCreateRequest;
use App\Http\Requests\User\UserListRequest;
use App\Http\Requests\User\UserStatusUpdateRequest;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class UserController extends Controller
{
    protected UserService $userService;

    public function __construct(UserService $userService)
    {
        $this->userService = $userService;
    }

    public function profile(Request $request): JsonResponse
    {
        $user = $request->user()->load([
            'role:id,name,slug',
            'userDetails',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'User profile retrieved successfully.',
            'data' => $user,
        ], Response::HTTP_OK);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {

        $user = $this->userService->updateProfile(
            $request->user(),
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'Profile updated successfully.',
            'data' => $user,
        ], Response::HTTP_OK);
    }

    public function index(UserListRequest $request): JsonResponse
    {
        $users = $this->userService->getUsers(
            $request->validated(),
            $request->user()
        );

        return response()->json([
            'success' => true,
            'message' => 'Users retrieved successfully.',
            'data' => $users,
        ], Response::HTTP_OK);
    }

    public function store(UserCreateRequest $request): JsonResponse
    {
        $user = $this->userService->createUser(
            $request->validated()
        );

        return response()->json([
            'success' => true,
            'message' => 'User created successfully.',
            'data' => $user,
        ], Response::HTTP_CREATED);
    }

    public function show(int $id): JsonResponse
    {
        $user = $this->userService->getUserById($id);

        return response()->json([
            'success' => true,
            'message' => 'User details retrieved successfully.',
            'data' => $user,
        ], Response::HTTP_OK);
    }

    public function updateStatus(
        UserStatusUpdateRequest $request,
        User $user
    ): JsonResponse {
        if ($request->user()->is($user)) {
            return response()->json([
                'success' => false,
                'message' => 'You cannot change your own account status.',
            ], Response::HTTP_FORBIDDEN);
        }

        $user = $this->userService->updateUserStatus(
            $user,
            $request->boolean('is_active')
        );

        return response()->json([
            'success' => true,
            'message' => $user->is_active
                ? 'User activated successfully.'
                : 'User deactivated successfully.',
            'data' => $user,
        ], Response::HTTP_OK);
    }
}
