<?php

namespace App\Models;

use Database\Factories\RoomHotelFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RoomHotel extends Model
{
    /** @use HasFactory<RoomHotelFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'name',
        'address',
        'contact_person',
        'contact_number',
        'notes',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(RoomHotelRoom::class, 'hotel_id');
    }

    public function eventAssignments(): HasMany
    {
        return $this->hasMany(RoomEventHotel::class, 'hotel_id');
    }
}
