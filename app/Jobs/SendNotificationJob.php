<?php

namespace App\Jobs;

use App\Services\NotificationService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class SendNotificationJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /**
     * @param  array<int, int|string>  $userIds
     * @param  array<string, mixed>  $data
     */
    public function __construct(
        public array $userIds,
        public string $title,
        public string $body,
        public array $data = []
    ) {}

    public function handle(NotificationService $notificationService): void
    {
        $notificationService->sendNotification(
            $this->userIds,
            $this->title,
            $this->body,
            $this->data
        );
    }

    public function failed(Throwable $exception): void
    {
        logger()->error('Notification job failed.', [
            'user_ids' => $this->userIds,
            'message' => $exception->getMessage(),
        ]);
    }
}
