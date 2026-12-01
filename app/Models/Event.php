<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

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

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_published', false);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function invitedUsers(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'event_invitations'
        )->withTimestamps();
    }
}
