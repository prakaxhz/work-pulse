<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $location
 * @property Carbon $date
 * @property string $time
 * @property string $reminder
 * @property Carbon $publish_at
 * @property bool $is_published
 * @property Carbon|null $published_at
 * @property int $created_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Event extends Model
{
    protected $table = 'events';

    protected $fillable = [
        'title',
        'description',
        'location',
        'date',
        'time',
        'reminder',
        'publish_at',
        'is_published',
        'published_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date:Y-m-d',
            'publish_at' => 'datetime',
            'is_published' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    public function isPublished(): bool
    {
        return (bool) $this->getAttribute('is_published');
    }

    public function isPending(): bool
    {
        return ! $this->isPublished();
    }

    public function publish(): void
    {
        if ($this->isPublished()) {
            return;
        }

        $this->forceFill([
            'is_published' => true,
            'published_at' => now(),
        ])->save();
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_published', false);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function invitedUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'event_invitations'
        )->withTimestamps();
    }
}
