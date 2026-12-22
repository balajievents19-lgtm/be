<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomEventHotel extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'event_id',
        'hotel_id',
        'rooms_reserved',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'rooms_reserved' => 'integer',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(RoomEvent::class, 'event_id');
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(RoomHotel::class, 'hotel_id');
    }
}
