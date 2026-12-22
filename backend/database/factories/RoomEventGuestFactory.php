<?php

namespace Database\Factories;

use App\Enums\RoomGuestAllocationStatus;
use App\Enums\RoomGuestType;
use App\Enums\RoomSharingPreference;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RoomEventGuest>
 */
class RoomEventGuestFactory extends Factory
{
    protected $model = RoomEventGuest::class;

    public function definition(): array
    {
        return [
            'event_id' => RoomEvent::factory(),
            'name' => fake()->name(),
            'mobile' => '9'.fake()->numerify('#########'),
            'family_group_name' => fake()->lastName().' Family',
            'guest_reference_id' => 'G-'.fake()->unique()->numerify('####'),
            'guest_type' => RoomGuestType::Family,
            'male_count' => 1,
            'female_count' => 1,
            'adult_count' => 2,
            'child_count' => 0,
            'total_persons' => 2,
            'sharing_preference' => RoomSharingPreference::OwnFamily,
            'allocation_status' => RoomGuestAllocationStatus::NotAllocated,
            'missing_mobile_warning' => false,
            'count_inconsistency' => false,
        ];
    }
}
