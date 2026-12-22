<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomEventStaff extends Model
{
    protected $table = 'room_event_staff';

    protected $fillable = [
        'event_id',
        'user_id',
        'can_manage',
    ];

    protected function casts(): array
    {
        return [
            'can_manage' => 'boolean',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(RoomEvent::class, 'event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
