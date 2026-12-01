<?php

namespace App\Services;

use App\Models\Leave;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    /**
     * @return LengthAwarePaginator<int, Leave>
     */
    public function getLeaves(User $user, bool $isAdmin): LengthAwarePaginator
    {
        $query = Leave::query()->with('user:id,name,email');

        if (! $isAdmin) {
            $query->where('user_id', $user->id);
        }

        return $query->latest()->paginate(15);
    }

    public function getLeave(User $user, Leave $leave, bool $isAdmin): Leave
    {
        $this->ensureOwnerOrAdmin($user, $leave, $isAdmin);

        return $leave->load('user:id,name,email');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createLeave(User $user, array $data, bool $isAdmin): Leave
    {
        $targetUserId = $isAdmin
            ? ($data['user_id'] ?? $user->id)
            : $user->id;

        $this->validateDates($data);

        $this->ensureNoOverlappingLeave(
            $targetUserId,
            $data['from_date'],
            $data['to_date']
        );

        return Leave::create([
            'user_id' => $targetUserId,
            'leave_type' => $data['leave_type'],
            'duration' => $data['duration'],
            'from_date' => $data['from_date'],
            'to_date' => $data['to_date'],
            'reason' => $data['reason'],
            'status' => 'pending',
            'reject_reason' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateLeave(
        User $user,
        Leave $leave,
        array $data,
        bool $isAdmin
    ): Leave {
        $this->ensureOwnerOrAdmin($user, $leave, $isAdmin);

        // Employee can only edit pending requests
        if (! $isAdmin && ! $leave->canBeEdited()) {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave requests can be edited.',
            ]);
        }

        // Admin can edit any leave request
        // Employee can edit only their own
        $mergedData = [
            'leave_type' => $data['leave_type'] ?? $leave->leave_type,
            'duration' => $data['duration'] ?? $leave->duration,
            'from_date' => $data['from_date'] ?? $leave->from_date->toDateString(),
            'to_date' => $data['to_date'] ?? $leave->to_date->toDateString(),
            'reason' => $data['reason'] ?? $leave->reason,
        ];

        $this->validateDates($mergedData);

        $this->ensureNoOverlappingLeave(
            $leave->user_id,
            $mergedData['from_date'],
            $mergedData['to_date'],
            $leave->id
        );

        $leave->update($mergedData);

        return $leave->refresh();
    }

    public function cancelLeave(User $user, Leave $leave, bool $isAdmin): Leave
    {
        $this->ensureOwnerOrAdmin($user, $leave, $isAdmin);

        if (! $isAdmin && ! $leave->canBeCancelled()) {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave requests can be cancelled.',
            ]);
        }

        if ($leave->isCancelled()) {
            throw ValidationException::withMessages([
                'status' => 'This leave is already cancelled.',
            ]);
        }

        $leave->cancel();

        return $leave->refresh();
    }

    public function approveLeave(Leave $leave): Leave
    {
        if (! $leave->isPending()) {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave requests can be approved.',
            ]);
        }

        $leave->approve();

        return $leave->refresh();
    }

    public function rejectLeave(Leave $leave, string $rejectReason): Leave
    {
        if (! $leave->isPending()) {
            throw ValidationException::withMessages([
                'status' => 'Only pending leave requests can be rejected.',
            ]);
        }

        $leave->reject($rejectReason);

        return $leave->refresh();
    }

    public function deleteLeave(Leave $leave): void
    {
        $leave->delete();
    }

    private function ensureOwnerOrAdmin(
        User $user,
        Leave $leave,
        bool $isAdmin
    ): void {
        if (! $isAdmin && (int) $leave->user_id !== (int) $user->id) {
            abort(Response::HTTP_FORBIDDEN, 'You are not authorized to access this leave request.');
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function validateDates(array $data): void
    {
        $fromDate = Carbon::parse($data['from_date'])->startOfDay();
        $toDate = Carbon::parse($data['to_date'])->startOfDay();

        if ($toDate->lt($fromDate)) {
            throw ValidationException::withMessages([
                'to_date' => 'The end date must be on or after the start date.',
            ]);
        }

        if (
            $data['duration'] === 'single' &&
            ! $fromDate->equalTo($toDate)
        ) {
            throw ValidationException::withMessages([
                'duration' => 'Single-day leave must have the same from_date and to_date.',
            ]);
        }
    }

    private function ensureNoOverlappingLeave(
        int $userId,
        string $fromDate,
        string $toDate,
        ?int $excludeLeaveId = null
    ): void {
        $query = Leave::where('user_id', $userId)
            ->whereIn('status', ['pending', 'approved'])
            ->whereDate('from_date', '<=', $toDate)
            ->whereDate('to_date', '>=', $fromDate);

        if ($excludeLeaveId) {
            $query->where('id', '!=', $excludeLeaveId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'from_date' => 'You already have a leave request overlapping these dates.',
            ]);
        }
    }
}
