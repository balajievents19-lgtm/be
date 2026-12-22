<?php

namespace Database\Factories;

use App\Enums\RoomEventStatus;
use App\Models\RoomEvent;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomEvent>
 */
class RoomEventFactory extends Factory
{
    protected $model = RoomEvent::class;

    public function definition(): array
    {
        return [
            'name' => fake()->firstName().' Wedding',
            'reference_number' => 'EVT-'.fake()->unique()->numerify('####'),
            'arrival_date' => now()->addDays(10)->toDateString(),
            'departure_date' => now()->addDays(12)->toDateString(),
            'status' => RoomEventStatus::Active,
            'notes' => null,
        ];
    }
}
