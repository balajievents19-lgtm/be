<?php

namespace Database\Factories;

use App\Models\RoomHotel;
use App\Models\RoomHotelRoom;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomHotelRoom>
 */
class RoomHotelRoomFactory extends Factory
{
    protected $model = RoomHotelRoom::class;

    public function definition(): array
    {
        return [
            'hotel_id' => RoomHotel::factory(),
            'room_number' => (string) fake()->unique()->numberBetween(101, 9999),
            'floor' => (string) fake()->numberBetween(1, 5),
            'room_type' => 'standard',
            'bed_capacity' => 2,
            'extra_bed_capacity' => 1,
            'is_active' => true,
            'notes' => null,
        ];
    }
}
