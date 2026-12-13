<?php

namespace App\Listeners;

use App\Events\LeaveCreated;
use App\Jobs\SendNotificationJob;
use App\Models\User;

class LeaveCreatedListener
{
    public function handle(LeaveCreated $event): void
    {
        if ($event->actorIsAdmin) {
            $userIds = [$event->leave->user_id];

            $title = 'New Leave Request';
            $body = 'A leave request has been created for you by an administrator.';
        } else {
            $userIds = User::query()
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('slug', 'admin'))
                ->pluck('id')
                ->all();

            $title = 'New Leave Request';
            $body = 'An employee has submitted a leave request.';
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
                'action' => 'created',
                'leave_id' => (string) $event->leave->id,
            ]
        )->afterCommit();
    }
}
