<?php

namespace App\Listeners;

use App\Events\LeaveUpdated;
use App\Jobs\SendNotificationJob;
use App\Models\User;

class LeaveUpdatedListener
{
    public function handle(LeaveUpdated $event): void
    {
        if ($event->actorIsAdmin) {
            $userIds = [$event->leave->user_id];

            $title = 'Leave Request Updated';
            $body = 'Your leave request has been updated by an administrator.';
        } else {
            $userIds = User::query()
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('slug', 'admin'))
                ->pluck('id')
                ->all();

            $title = 'Leave Request Updated';
            $body = 'An employee has updated their leave request.';
        }

        if (empty($userIds)) {
            return;
        }

        SendNotificationJob::dispatch(
            $userIds,
            $title,
            $body,
            [
                'type' => 'leave',
                'action' => 'updated',
                'leave_id' => (string) $event->leave->id,
            ]
        )->afterCommit();
    }
}
