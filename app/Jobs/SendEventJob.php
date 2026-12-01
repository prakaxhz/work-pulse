<?php

namespace App\Jobs;

use App\Models\Event;
use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendEventJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(
        public int $eventId
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        $event = Event::with('invitedUsers')->find($this->eventId);

        if (! $event || ! $event->isPublished()) {
            return;
        }

        $notificationService->sendEventPublishedNotification($event);
    }
}
