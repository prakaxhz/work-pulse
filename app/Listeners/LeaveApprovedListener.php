<?php

namespace App\Listeners;

use App\Events\LeaveApproved;
use App\Jobs\SendNotificationJob;

class LeaveApprovedListener
{
    public function handle(LeaveApproved $event): void
    {
        if (! $event->leave->user_id) {
            return;
        }

        SendNotificationJob::dispatch(
            [$event->leave->user_id],
            'Leave Approved',
            'Your leave request has been approved.',
            [
                'type' => 'leave',
                'action' => 'approved',
                'leave_id' => (string) $event->leave->id,
            ]
        )->afterCommit();
    }
}
