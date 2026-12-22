<?php

namespace App\Models;

use Database\Factories\RoomHotelRoomFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomHotelRoom extends Model
{
    /** @use HasFactory<RoomHotelRoomFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'hotel_id',
        'room_number',
        'floor',
        'room_type',
        'bed_capacity',
        'extra_bed_capacity',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'bed_capacity' => 'integer',
            'extra_bed_capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function hotel(): BelongsTo
    {
        return $this->belongsTo(RoomHotel::class, 'hotel_id');
    }

    public function allocationRooms(): HasMany
    {
        return $this->hasMany(RoomAllocationRoom::class, 'room_id');
    }

    public function totalCapacity(): int
    {
        return max(0, (int) $this->bed_capacity) + max(0, (int) $this->extra_bed_capacity);
    }
}
