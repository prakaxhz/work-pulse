<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Leave\LeaveCreateRequest;
use App\Http\Requests\Leave\LeaveRejectRequest;
use App\Http\Requests\Leave\LeaveUpdateRequest;
use App\Models\Leave;
use App\Models\User;
use App\Services\LeaveService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class LeaveController extends Controller
{
    public function __construct(
        private LeaveService $leaveService
    ) {}

    /**
     * List leaves
     * Admin: all leaves
     * Employee: own leaves
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $leaves = $this->leaveService->getLeaves($user, $isAdmin);

        return response()->json([
            'success' => true,
            'message' => 'Leave list fetched successfully.',
            'data' => $leaves,
        ], Response::HTTP_OK);
    }

    /**
     * Show specific leave
     */
    public function show(Request $request, Leave $leave): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();
        $data = $this->leaveService->getLeave(
            $user,
            $leave,
            $isAdmin
        );

        return response()->json([
            'success' => true,
            'message' => 'Leave fetched successfully.',
            'data' => $data,
        ], Response::HTTP_OK);
    }

    /**
     * Create leave
     */
    public function store(LeaveCreateRequest $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $leave = $this->leaveService->createLeave(
            $user,
            $request->validated(),
            $isAdmin
        );

        return response()->json([
            'success' => true,
            'message' => 'Leave request created successfully.',
            'data' => $leave,
        ], Response::HTTP_CREATED);
    }

    /**
     * Update leave
     * Admin: any leave
     * Employee: own pending leave only
     */
    public function update(LeaveUpdateRequest $request, Leave $leave): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $updatedLeave = $this->leaveService->updateLeave(
            $user,
            $leave,
            $request->validated(),
            $isAdmin
        );

        return response()->json([
            'success' => true,
            'message' => 'Leave request updated successfully.',
            'data' => $updatedLeave,
        ], Response::HTTP_OK);
    }

    /**
     * Cancel leave
     */
    public function cancel(Request $request, Leave $leave): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->isAdmin();

        $cancelledLeave = $this->leaveService->cancelLeave(
            $user,
            $leave,
            $isAdmin
        );

        return response()->json([
            'success' => true,
            'message' => 'Leave request cancelled successfully.',
            'data' => $cancelledLeave,
        ], Response::HTTP_OK);
    }

    /**
     * Admin approve leave
     */
    public function approve(Request $request, Leave $leave): JsonResponse
    {
        $user = $request->user();

        $this->authorizeAdmin($user);

        $approvedLeave = $this->leaveService->approveLeave($leave, $user);

        return response()->json([
            'success' => true,
            'message' => 'Leave approved successfully.',
            'data' => $approvedLeave,
        ], Response::HTTP_OK);
    }

    /**
     * Admin reject leave
     */
    public function reject(LeaveRejectRequest $request, Leave $leave): JsonResponse
    {
        $user = $request->user();

        $this->authorizeAdmin($user);

        $validated = $request->validated();

        $rejectedLeave = $this->leaveService->rejectLeave(
            $leave,
            $validated['reject_reason'],
            $user
        );

        return response()->json([
            'success' => true,
            'message' => 'Leave rejected successfully.',
            'data' => $rejectedLeave,
        ], Response::HTTP_OK);
    }

    /**
     * Delete leave - admin only
     */
    public function destroy(Request $request, Leave $leave): JsonResponse
    {
        $this->authorizeAdmin($request->user());

        $this->leaveService->deleteLeave($leave);

        return response()->json([
            'success' => true,
            'message' => 'Leave deleted successfully.',
        ], Response::HTTP_OK);
    }

    /**
     * Admin role helper
     */
    private function authorizeAdmin(User $user): void
    {
        abort_unless($user->isAdmin(), Response::HTTP_FORBIDDEN, 'Admin access only.');
    }
}
