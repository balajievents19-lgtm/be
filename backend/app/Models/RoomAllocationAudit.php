<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomAllocationAudit extends Model
{
    protected $fillable = [
        'event_id',
        'guest_id',
        'allocation_id',
        'user_id',
        'action',
        'payload',
        'reason',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(RoomEvent::class, 'event_id');
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(RoomEventGuest::class, 'guest_id');
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(RoomAllocation::class, 'allocation_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
