<?php

namespace Tests\Feature\RoomAllocation;

use App\Filament\Resources\RoomAllocations\Pages\ViewRoomAllocation;
use App\Filament\Resources\RoomEventGuests\Pages\ListRoomEventGuests;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\RoomEventHotel;
use App\Models\RoomHotel;
use App\Models\RoomHotelRoom;
use App\Models\User;
use App\Support\Rbac\AdminModules;
use App\Support\RoomAllocation\RoomAllocationService;
use Database\Seeders\RBACSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RoomAllocationViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_allocation_view_shows_guest_room_and_history(): void
    {
        $this->seed(RBACSeeder::class);

        $admin = User::factory()->create(['email' => 'rooms.view@balaji.test']);
        $admin->assignRole(AdminModules::ROLE_SUPER_ADMIN);

        $event = RoomEvent::factory()->create(['name' => 'View Test Event']);
        $hotel = RoomHotel::factory()->create(['name' => 'View Test Hotel']);
        $room = RoomHotelRoom::factory()->create([
            'hotel_id' => $hotel->id,
            'room_number' => '201',
            'bed_capacity' => 2,
            'extra_bed_capacity' => 0,
        ]);
        RoomEventHotel::query()->create([
            'event_id' => $event->id,
            'hotel_id' => $hotel->id,
            'rooms_reserved' => 1,
        ]);
        $guest = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'name' => 'View Test Guest',
            'mobile' => '9000000099',
            'total_persons' => 1,
            'male_count' => 0,
            'female_count' => 1,
        ]);

        $allocation = app(RoomAllocationService::class)->allocate($guest, [
            'sharing_confirmed' => true,
            'rooms' => [['room_id' => $room->id, 'persons' => 1, 'male_count' => 0, 'female_count' => 1]],
        ], $admin);

        $this->actingAs($admin);

        Livewire::test(ViewRoomAllocation::class, ['record' => $allocation->getRouteKey()])
            ->assertSuccessful()
            ->assertSee($allocation->allocation_reference)
            ->assertSee('View Test Event')
            ->assertSee('View Test Guest')
            ->assertSee('View Test Hotel')
            ->assertSee('201')
            ->assertSee('created');
    }

    public function test_filament_capacity_overflow_shows_blocked_notification(): void
    {
        $this->seed(RBACSeeder::class);

        $admin = User::factory()->create(['email' => 'rooms.capacity@balaji.test']);
        $admin->assignRole(AdminModules::ROLE_SUPER_ADMIN);

        $event = RoomEvent::factory()->create();
        $hotel = RoomHotel::factory()->create();
        $room = RoomHotelRoom::factory()->create([
            'hotel_id' => $hotel->id,
            'bed_capacity' => 2,
            'extra_bed_capacity' => 0,
        ]);
        RoomEventHotel::query()->create([
            'event_id' => $event->id,
            'hotel_id' => $hotel->id,
            'rooms_reserved' => 1,
        ]);
        $guest = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'total_persons' => 3,
            'male_count' => 2,
            'female_count' => 1,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListRoomEventGuests::class)
            ->callTableAction('allocate', $guest, [
                'room_id' => $room->id,
                'persons' => 3,
            ])
            ->assertNotified('Allocation blocked');

        $this->assertNull($guest->fresh()->activeAllocation());
    }
}
