<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Leave extends Model
{
    protected $fillable = [
        'user_id',
        'leave_type',
        'duration',
        'from_date',
        'to_date',
        'reason',
        'status',
        'reject_reason',
    ];

    protected $casts = [
        'from_date' => 'date',
        'to_date' => 'date',
    ];

    // Relationships

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // Encapsulation helper methods

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isSingleDay(): bool
    {
        return $this->duration === 'single';
    }

    public function canBeEdited(): bool
    {
        return $this->isPending();
    }

    public function canBeCancelled(): bool
    {
        return $this->isPending();
    }

    public function cancel(): void
    {
        $this->update([
            'status' => 'cancelled',
            'reject_reason' => null,
        ]);
    }

    public function approve(): void
    {
        $this->update([
            'status' => 'approved',
            'reject_reason' => null,
        ]);
    }

    public function reject(string $rejectReason): void
    {
        $this->update([
            'status' => 'rejected',
            'reject_reason' => $rejectReason,
        ]);
    }
}
