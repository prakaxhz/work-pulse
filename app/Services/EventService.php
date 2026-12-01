<?php

namespace App\Services;

use App\Jobs\SendEventJob;
use App\Models\Event;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class EventService
{
    /**
     * @return LengthAwarePaginator<int, Event>
     */
    public function getEvents(User $user): LengthAwarePaginator
    {
        $query = Event::query()
            ->with([
                'creator:id,name,email',
                'invitedUsers:id,name,email',
            ]);

        if (! $user->isAdmin()) {
            $query->whereHas('invitedUsers', function (Builder $query) use ($user) {
                $query->where('users.id', $user->id);
            });

            $query->published();
        }

        return $query
            ->latest('date')
            ->latest('time')
            ->paginate(15);
    }

    public function getEventById(int $eventId, User $user): Event
    {
        $query = Event::query()
            ->with([
                'creator:id,name,email',
                'invitedUsers:id,name,email',
            ]);

        if (! $user->isAdmin()) {
            $query->whereHas('invitedUsers', function (Builder $query) use ($user) {
                $query->where('users.id', $user->id);
            });

            $query->published();
        }

        return $query->findOrFail($eventId);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function calculatePublishAt(array $data): Carbon
    {
        $timezone = config('app.timezone', 'Asia/Kolkata');

        $eventDateTime = Carbon::parse(
            $data['date'].' '.$data['time'],
            $timezone
        );

        $publishAt = match ($data['reminder'] ?? 'immediately') {
            '1_hour' => $eventDateTime->copy()->subHour(),
            '2_hours' => $eventDateTime->copy()->subHours(2),
            '1_day' => $eventDateTime->copy()->subDay(),
            default => Carbon::now($timezone),
        };

        return $publishAt->lessThanOrEqualTo(now($timezone))
            ? Carbon::now($timezone)
            : $publishAt;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createEvent(array $data, User $user): Event
    {
        $shouldDispatchNotification = false;

        $event = DB::transaction(function () use (
            $data,
            $user,
            &$shouldDispatchNotification
        ) {
            $inviteUsers = $data['invite_users'] ?? [];

            $inviteUsers[] = $user->id;

            $inviteUsers = array_unique($inviteUsers);

            unset($data['invite_users']);

            $publishAt = $this->calculatePublishAt($data);

            $event = Event::create([
                ...$data,
                'created_by' => $user->id,
                'publish_at' => $publishAt,
            ]);

            $event->invitedUsers()->sync($inviteUsers);

            if ($publishAt->lessThanOrEqualTo(now())) {
                $event->publish();

                $shouldDispatchNotification = true;
            }

            return $event;
        });

        if ($shouldDispatchNotification) {
            SendEventJob::dispatch($event->id);
        }

        return $event->load([
            'creator:id,name,email',
            'invitedUsers:id,name,email',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(Event $event, array $data): Event
    {
        $shouldDispatchNotification = false;

        $event = DB::transaction(function () use (
            $event,
            $data,
            &$shouldDispatchNotification
        ) {
            $event = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (array_key_exists('invite_users', $data)) {
                $inviteUsers = $data['invite_users'] ?? [];

                $inviteUsers[] = $event->created_by;

                $event->invitedUsers()->sync(
                    array_unique($inviteUsers)
                );

                unset($data['invite_users']);
            }

            $scheduleChanged =
                array_key_exists('date', $data) ||
                array_key_exists('time', $data) ||
                array_key_exists('reminder', $data);

            if (! empty($data)) {
                $event->update($data);
            }

            if ($event->isPending() && $scheduleChanged) {
                $publishAt = $this->calculatePublishAt([
                    'date' => $event->date->format('Y-m-d'),
                    'time' => $event->time,
                    'reminder' => $event->reminder,
                ]);

                $event->update([
                    'publish_at' => $publishAt,
                ]);

                if ($publishAt->lessThanOrEqualTo(now())) {
                    $event->publish();

                    $shouldDispatchNotification = true;
                }
            }

            return $event->refresh();
        });

        if ($shouldDispatchNotification) {
            SendEventJob::dispatch($event->id);
        }

        return $event->load([
            'creator:id,name,email',
            'invitedUsers:id,name,email',
        ]);
    }

    public function deleteEvent(Event $event): void
    {
        $event->delete();
    }
}
