<?php

namespace App\Listeners;

use App\Events\LeaveCancelled;
use App\Jobs\SendNotificationJob;
use App\Models\User;

class LeaveCancelledListener
{
    public function handle(LeaveCancelled $event): void
    {
        if ($event->actorIsAdmin) {
            $userIds = [$event->leave->user_id];

            $title = 'Leave Cancelled';
            $body = 'Your leave request has been cancelled by an administrator.';
        } else {
            $userIds = User::query()
                ->where('is_active', true)
                ->whereHas('role', fn ($query) => $query->where('slug', 'admin'))
                ->pluck('id')
                ->all();

            $title = 'Leave Cancelled';
            $body = 'An employee has cancelled their leave request.';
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
                'action' => 'cancelled',
                'leave_id' => (string) $event->leave->id,
            ]
        )->afterCommit();
    }
}
