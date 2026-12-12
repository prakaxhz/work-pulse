<?php

namespace App\Services;

use App\Events\EventCreated;
use App\Events\EventDeleted;
use App\Events\EventPublished;
use App\Events\EventUpdated;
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

        return DB::transaction(function () use ($data, $user) {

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
            }

            EventCreated::dispatch($event);

            return $event;
        })->load([
            'creator:id,name,email',
            'invitedUsers:id,name,email',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updateEvent(Event $event, array $data): Event
    {

        return DB::transaction(function () use ($event, $data) {

            $event = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            $hasChanges = false;

            $scheduleChanged =
                array_key_exists('date', $data) ||
                array_key_exists('time', $data) ||
                array_key_exists('reminder', $data);

            if (array_key_exists('invite_users', $data)) {
                $inviteUsers = $data['invite_users'] ?? [];

                $inviteUsers[] = $event->created_by;

                $syncResult = $event->invitedUsers()->sync(
                    array_unique($inviteUsers)
                );

                unset($data['invite_users']);

                if (
                    ! empty($syncResult['attached']) ||
                    ! empty($syncResult['detached']) ||
                    ! empty($syncResult['updated'])
                ) {
                    $hasChanges = true;
                }
            }

            if (! empty($data)) {
                $event->fill($data);

                if ($event->isDirty()) {
                    $event->save();

                    $hasChanges = true;
                }
            }

            $wasPublished = $event->isPublished();

            if ($event->isPending() && $scheduleChanged) {
                $publishAt = $this->calculatePublishAt([
                    'date' => $event->date->format('Y-m-d'),
                    'time' => $event->time,
                    'reminder' => $event->reminder,
                ]);

                $event->update([
                    'publish_at' => $publishAt,
                ]);

                $hasChanges = true;

                if ($publishAt->lessThanOrEqualTo(now())) {
                    $event->publish();
                }
            }

            if ($hasChanges) {

                if (! $wasPublished && $event->isPublished()) {
                    EventPublished::dispatch($event);
                } else {
                    EventUpdated::dispatch($event);
                }
            }

            return $event->refresh();
        })->load([
            'creator:id,name,email',
            'invitedUsers:id,name,email',
        ]);
    }

    public function deleteEvent(Event $event): void
    {
        DB::transaction(function () use ($event) {
            $event = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            $wasPublished = $event->isPublished();
            $userIds = $wasPublished
                ? $event->invitedUsers()->pluck('users.id')->all()
                : [];

            $eventId = $event->id;
            $eventTitle = $event->title;

            $event->delete();

            if ($wasPublished) {
                EventDeleted::dispatch(
                    $eventId,
                    $eventTitle,
                    $userIds
                );
            }
        });
    }

    public function publishEvent(int $eventId): ?Event
    {
        return DB::transaction(function () use ($eventId) {

            $event = Event::query()
                ->whereKey($eventId)
                ->lockForUpdate()
                ->first();

            if (! $event || $event->isPublished()) {
                return null;
            }

            if ($event->publish_at->isFuture()) {
                return null;
            }

            $event->publish();

            EventPublished::dispatch($event);

            return $event;
        });
    }
}
