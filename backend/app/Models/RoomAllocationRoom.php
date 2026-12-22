<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoomAllocationRoom extends Model
{
    protected $fillable = [
        'allocation_id',
        'hotel_id',
        'room_id',
        'persons_assigned',
        'extra_beds',
        'male_count',
        'female_count',
    ];

    protected function casts(): array
    {
        return [
            'persons_assigned' => 'integer',
            'extra_beds' => 'integer',
            'male_count' => 'integer',
            'female_count' => 'integer',
        ];
    }

    public function allocation(): BelongsTo
    {
        return $this->belongsTo(RoomAllocation::class, 'allocation_id');
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(RoomHotel::class, 'hotel_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(RoomHotelRoom::class, 'room_id');
    }
}
