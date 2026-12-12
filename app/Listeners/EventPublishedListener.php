<?php

namespace App\Listeners;

use App\Events\EventPublished;
use App\Jobs\SendNotificationJob;

class EventPublishedListener
{
    public function handle(EventPublished $event): void
    {
        $userIds = $event->event
            ->invitedUsers()
            ->pluck('users.id')
            ->all();

        if (empty($userIds)) {
            return;
        }

        SendNotificationJob::dispatch(
            $userIds,
            'Event Published',
            "The event {$event->event->title} is now published.",
            [
                'type' => 'event',
                'action' => 'published',
                'event_id' => (string) $event->event->id,
            ]
        )->afterCommit();
    }
}
