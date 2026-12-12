<?php

namespace App\Listeners;

use App\Events\EventUpdated;
use App\Jobs\SendNotificationJob;

class EventUpdatedListener
{
    public function handle(EventUpdated $event): void
    {
        if (! $event->event->isPublished()) {
            return;
        }

        $userIds = $event->event
            ->invitedUsers()
            ->pluck('users.id')
            ->all();

        if (empty($userIds)) {
            return;
        }

        SendNotificationJob::dispatch(
            $userIds,
            'Event Updated',
            "The event {$event->event->title} has been updated.",
            [
                'type' => 'event',
                'action' => 'updated',
                'event_id' => (string) $event->event->id,
            ]
        )->afterCommit();
    }
}
