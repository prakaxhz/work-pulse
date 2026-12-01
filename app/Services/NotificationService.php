<?php

namespace App\Services;

use App\Models\Event;

class NotificationService
{

    public function sendEventPublishedNotification(Event $event): void
    {
        $users = $event->invitedUsers()
            ->where('users.id', '!=', $event->created_by)
            ->get();

        foreach ($users as $user) {

            // Integrate your existing FCM notification service here.
            // Get user's active device tokens.
            // Send event notification.
        }
    }
}
