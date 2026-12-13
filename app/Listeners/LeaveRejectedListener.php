<?php

namespace App\Listeners;

use App\Events\LeaveRejected;
use App\Jobs\SendNotificationJob;

class LeaveRejectedListener
{
    public function handle(LeaveRejected $event): void
    {
        if (! $event->leave->user_id) {
            return;
        }

        SendNotificationJob::dispatch(
            [$event->leave->user_id],
            'Leave Rejected',
            'Your leave request has been rejected.',
            [
                'type' => 'leave',
                'action' => 'rejected',
                'leave_id' => (string) $event->leave->id,
            ]
        )->afterCommit();
    }
}
