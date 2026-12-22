<?php

namespace Database\Factories;

use App\Models\RoomHotel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomHotel>
 */
class RoomHotelFactory extends Factory
{
    protected $model = RoomHotel::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->company().' Hotel',
            'address' => fake()->address(),
            'contact_person' => fake()->name(),
            'contact_number' => '9'.fake()->numerify('#########'),
            'notes' => null,
            'is_active' => true,
        ];
    }
}
