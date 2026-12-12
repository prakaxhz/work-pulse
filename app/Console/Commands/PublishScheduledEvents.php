<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Services\EventService;
use Illuminate\Console\Command;

class PublishScheduledEvents extends Command
{
    protected $signature = 'events:publish-scheduled';

    protected $description = 'Publish scheduled events';

    public function handle(EventService $eventService): int
    {
        $publishedCount = 0;

        Event::pending()
            ->where('publish_at', '<=', now())
            ->select('id')
            ->chunkById(100, function ($events) use (
                $eventService,
                &$publishedCount
            ) {
                foreach ($events as $event) {
                    if ($eventService->publishEvent($event->id)) {
                        $publishedCount++;
                    }
                }
            });

        $this->info("Successfully published {$publishedCount} scheduled events.");

        return self::SUCCESS;
    }
}
