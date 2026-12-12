<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\Notification as UserNotification;
use App\Models\User;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Contract\Messaging;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Throwable;

class NotificationService
{
    public function __construct(
        protected Container $container
    ) {}

    /**
     * @param  array<int, int|string>  $userIds
     * @param  array<string, mixed>  $data
     */
    public function sendNotification(
        array $userIds,
        string $title,
        string $body,
        array $data = []
    ): void {
        $userIds = array_values(array_unique(array_filter(
            $userIds,
            fn (mixed $id): bool => is_numeric($id) && (int) $id > 0
        )));

        if (empty($userIds)) {
            return;
        }

        $validUserIds = User::query()
            ->whereIn('id', $userIds)
            ->pluck('id')
            ->all();

        if (empty($validUserIds)) {
            return;
        }

        $type = is_string($data['type'] ?? null) ? $data['type'] : 'general';
        $action = is_string($data['action'] ?? null) ? $data['action'] : 'general';

        DB::transaction(function () use (
            $validUserIds,
            $type,
            $action,
            $data,
            $title,
            $body,
        ): void {
            foreach ($validUserIds as $userId) {
                UserNotification::query()->create([
                    'user_id' => $userId,
                    'type' => $type,
                    'action' => $action,
                    'title' => $title,
                    'body' => $body,
                    'data' => $data,
                ]);
            }
        });

        $tokens = DeviceToken::query()
            ->whereIn('user_id', $validUserIds)
            ->pluck('token')
            ->unique()
            ->values()
            ->all();

        if (empty($tokens)) {
            Log::info('Notifications saved, but no FCM device tokens were found.', [
                'user_ids' => $validUserIds,
            ]);

            return;
        }

        try {
            $messaging = $this->resolveMessaging();
        } catch (Throwable $exception) {
            Log::warning('Notifications saved, but Firebase messaging is unavailable.', [
                'user_ids' => $validUserIds,
                'message' => $exception->getMessage(),
            ]);

            return;
        }

        $fcmData = [];
        foreach ($data as $key => $value) {
            if ($key === '') {
                continue;
            }

            $fcmData[$key] = is_scalar($value) ? (string) $value : (string) json_encode($value);
        }

        $message = CloudMessage::new()
            ->withNotification(
                Notification::create($title, $body)
            )
            ->withData($fcmData);

        foreach (array_chunk($tokens, 500) as $tokenChunk) {
            try {
                $report = $messaging->sendMulticast(
                    $message,
                    $tokenChunk
                );

                $invalidTokens = array_unique(array_merge(
                    $report->invalidTokens(),
                    $report->unknownTokens()
                ));

                if (! empty($invalidTokens)) {
                    DeviceToken::query()
                        ->whereIn('token', $invalidTokens)
                        ->delete();
                }

                Log::info('FCM notification completed.', [
                    'success_count' => $report->successes()->count(),
                    'failure_count' => $report->failures()->count(),
                ]);
            } catch (Throwable $exception) {
                Log::error('FCM multicast send failed.', [
                    'user_ids' => $validUserIds,
                    'token_count' => count($tokenChunk),
                    'message' => $exception->getMessage(),
                ]);
            }
        }
    }

    private function resolveMessaging(): Messaging
    {
        return $this->container->make(Messaging::class);
    }
}
