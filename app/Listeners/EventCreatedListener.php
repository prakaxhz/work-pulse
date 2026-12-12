<?php

namespace App\Listeners;

use App\Events\EventCreated;
use App\Jobs\SendNotificationJob;

class EventCreatedListener
{
    public function handle(EventCreated $event): void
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
            'New Event',
            "You have been invited to: {$event->event->title}",
            [
                'type' => 'event',
                'action' => 'created',
                'event_id' => (string) $event->event->id,
            ]
        )->afterCommit();
    }
}
