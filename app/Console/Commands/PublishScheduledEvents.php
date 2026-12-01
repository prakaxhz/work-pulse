<?php

namespace App\Console\Commands;

use App\Jobs\SendEventJob;
use App\Models\Event;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PublishScheduledEvents extends Command
{
    protected $signature = 'events:publish-scheduled';

    protected $description = 'Publish scheduled events';

    public function handle(): int
    {
        Event::pending()
            ->where('publish_at', '<=', now())
            ->select('id')
            ->chunkById(100, function ($events) {
                foreach ($events as $event) {

                    $shouldDispatch = DB::transaction(function () use ($event) {
                        $event = Event::query()
                            ->whereKey($event->id)
                            ->lockForUpdate()
                            ->first();

                        if (! $event || ! $event->isPending()) {
                            return false;
                        }

                        if ($event->publish_at->isFuture()) {
                            return false;
                        }

                        $event->publish();

                        return true;
                    });

                    if ($shouldDispatch) {
                        SendEventJob::dispatch($event->id);
                    }
                }
            });

        $this->info('Scheduled events processed successfully.');

        return self::SUCCESS;
    }
}
