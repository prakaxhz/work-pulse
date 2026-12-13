<?php

namespace App\Listeners;

use App\Events\LeaveDeleted;
use App\Jobs\SendNotificationJob;

class LeaveDeletedListener
{
    public function handle(LeaveDeleted $event): void
    {
        if ($event->userId <= 0) {
            return;
        }

        SendNotificationJob::dispatch(
            [$event->userId],
            'Leave Request Deleted',
            'Your leave request has been deleted by an administrator.',
            [
                'type' => 'leave',
                'action' => 'deleted',
                'leave_id' => (string) $event->leaveId,
            ]
        )->afterCommit();
    }
}
