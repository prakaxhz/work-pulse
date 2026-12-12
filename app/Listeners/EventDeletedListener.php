<?php

namespace App\Listeners;

use App\Events\EventDeleted;
use App\Jobs\SendNotificationJob;

class EventDeletedListener
{
    public function handle(EventDeleted $event): void
    {
        if (empty($event->userIds)) {
            return;
        }

        SendNotificationJob::dispatch(
            $event->userIds,
            'Event Cancelled',
            "The event {$event->eventTitle} has been cancelled.",
            [
                'type' => 'event',
                'action' => 'deleted',
                'event_id' => (string) $event->eventId,
            ]
        )->afterCommit();
    }
}
