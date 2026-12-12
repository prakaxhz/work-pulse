<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $table = 'notifications';

    protected $fillable = [
        'user_id',
        'type',
        'action',
        'title',
        'body',
        'data',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isRead(): bool
    {
        return $this->getAttribute('read_at') !== null;
    }

    public function isUnread(): bool
    {
        return ! $this->isRead();
    }

    public function markAsRead(): void
    {
        if ($this->isUnread()) {
            $this->forceFill([
                'read_at' => now(),
            ])->save();
        }
    }
}
