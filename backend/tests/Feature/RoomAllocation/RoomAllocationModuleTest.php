<?php

namespace Tests\Feature\RoomAllocation;

use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\RoomEventHotel;
use App\Models\RoomHotel;
use App\Models\RoomHotelRoom;
use App\Models\User;
use App\Support\Rbac\AdminModules;
use App\Support\RoomAllocation\RoomAllocationService;
use App\Support\RoomAllocation\RoomAutoAllocationService;
use Database\Seeders\RBACSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class RoomAllocationModuleTest extends TestCase
{
    use RefreshDatabase;

    private User $manager;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RBACSeeder::class);
        $this->manager = User::factory()->create(['email' => 'rooms.manager@balaji.test']);
        $this->manager->assignRole(AdminModules::ROLE_SUPER_ADMIN);
    }

    public function test_unauthenticated_room_events_api_is_not_public(): void
    {
        $this->getJson('/api/room-events')->assertUnauthorized();
    }

    public function test_content_manager_cannot_list_room_events(): void
    {
        $content = User::factory()->create(['email' => 'rooms.content@balaji.test']);
        $content->assignRole(AdminModules::ROLE_CONTENT_MANAGER);

        $this->actingAs($content)->getJson('/api/room-events')->assertForbidden();
    }

    public function test_guest_creation_import_allocation_capacity_and_stay_flow(): void
    {
        [$event, $room] = $this->inventory(capacity: 2);

        $this->actingAs($this->manager)
            ->postJson('/api/room-events/'.$event->id.'/guests', [
                'name' => 'Asha Sharma',
                'mobile' => '9876543210',
                'address' => 'Jhunjhunu',
                'family_group_name' => 'Sharma Family',
                'male_count' => 1,
                'female_count' => 1,
                'total_persons' => 2,
            ])
            ->assertCreated();

        $csv = UploadedFile::fake()->createWithContent('guests.csv', implode("\n", [
            'name,mobile,address,family_group_name,total_persons,male_count,female_count',
            'Asha Sharma,9876543210,Jhunjhunu,Sharma Family,2,1,1',
            'Ravi Verma,9123456780,Jhunjhunu,Verma Family,2,1,1',
        ]));

        $import = $this->actingAs($this->manager)
            ->post('/api/room-events/'.$event->id.'/guests/import', ['file' => $csv], ['Accept' => 'application/json'])
            ->assertOk()
            ->json('data');

        $this->assertSame(1, $import['created']);
        $this->assertSame(1, $import['duplicates']);

        $guest = RoomEventGuest::query()->where('name', 'Asha Sharma')->firstOrFail();

        $this->actingAs($this->manager)
            ->postJson('/api/room-events/guests/'.$guest->id.'/allocate', [
                'sharing_confirmed' => true,
                'rooms' => [[
                    'room_id' => $room->id,
                    'persons' => 2,
                    'male_count' => 1,
                    'female_count' => 1,
                ]],
            ])
            ->assertOk();

        $this->actingAs($this->manager)
            ->postJson('/api/room-events/guests/'.$guest->id.'/allocate', [
                'sharing_confirmed' => true,
                'rooms' => [[
                    'room_id' => $room->id,
                    'persons' => 3,
                    'male_count' => 2,
                    'female_count' => 1,
                ]],
            ])
            ->assertStatus(422);

        $other = RoomEventGuest::query()->where('name', 'Ravi Verma')->firstOrFail();
        $this->actingAs($this->manager)
            ->postJson('/api/room-events/guests/'.$other->id.'/allocate', [
                'sharing_confirmed' => true,
                'rooms' => [[
                    'room_id' => $room->id,
                    'persons' => 2,
                    'male_count' => 1,
                    'female_count' => 1,
                ]],
            ])
            ->assertStatus(422);

        $this->actingAs($this->manager)
            ->postJson('/api/room-events/guests/'.$guest->id.'/check-in')
            ->assertOk();
        $this->actingAs($this->manager)
            ->postJson('/api/room-events/guests/'.$guest->id.'/check-out')
            ->assertOk();

        $guest->refresh();
        $this->assertNotNull($guest->checked_in_at);
        $this->assertNotNull($guest->checked_out_at);
    }

    public function test_automatic_allocation_places_an_unallocated_guest(): void
    {
        [$event] = $this->inventory(capacity: 2);
        $guest = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'total_persons' => 2,
            'male_count' => 1,
            'female_count' => 1,
        ]);

        $result = app(RoomAutoAllocationService::class)->allocateEvent($event, $this->manager);

        $this->assertSame(1, $result['allocated']);
        $this->assertNotNull($guest->fresh()->activeAllocation());
    }

    public function test_duplicate_active_allocation_updates_the_same_guest_record(): void
    {
        [$event, $room] = $this->inventory(capacity: 3);
        $guest = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'total_persons' => 2,
            'male_count' => 1,
            'female_count' => 1,
        ]);

        $service = app(RoomAllocationService::class);
        $first = $service->allocate($guest, [
            'sharing_confirmed' => true,
            'rooms' => [['room_id' => $room->id, 'persons' => 2, 'male_count' => 1, 'female_count' => 1]],
        ], $this->manager);
        $second = $service->allocate($guest->fresh(), [
            'sharing_confirmed' => true,
            'change_reason' => 'Room transfer',
            'rooms' => [['room_id' => $room->id, 'persons' => 2, 'male_count' => 1, 'female_count' => 1]],
        ], $this->manager);

        $this->assertSame($first->id, $second->id);
        $this->assertSame(1, $guest->allocations()->where('status', 'active')->count());
    }

    public function test_guest_update_search_hotel_inventory_and_id_proof_privacy(): void
    {
        [$event, $room] = $this->inventory(capacity: 2);

        $created = $this->actingAs($this->manager)
            ->postJson('/api/room-events/'.$event->id.'/guests', [
                'name' => 'Meera Jain',
                'mobile' => '9988776655',
                'address' => 'Jhunjhunu',
                'family_group_name' => 'Jain Family',
                'total_persons' => 2,
                'male_count' => 1,
                'female_count' => 1,
            ])
            ->assertCreated()
            ->json('data');

        $this->actingAs($this->manager)
            ->putJson('/api/room-events/guests/'.$created['id'], [
                'address' => 'Jhunjhunu, Rajasthan',
                'id_proof_type' => 'Aadhaar',
                'id_proof_last4' => '1234',
            ])
            ->assertOk()
            ->assertJsonPath('data.address', 'Jhunjhunu, Rajasthan')
            ->assertJsonMissingPath('data.id_proof_path');

        $this->actingAs($this->manager)
            ->getJson('/api/room-events/'.$event->id.'/guests?q=Meera')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Meera Jain');

        $this->actingAs($this->manager)
            ->getJson('/api/room-events/hotels')
            ->assertOk()
            ->assertJsonPath('data.0.rooms_count', 1);

        $this->actingAs($this->manager)
            ->getJson('/api/room-events/hotels/'.$room->hotel_id.'/rooms')
            ->assertOk()
            ->assertJsonPath('data.0.capacity', 2)
            ->assertJsonPath('data.0.available', 2);

        $proof = UploadedFile::fake()->image('id.jpg');
        $this->actingAs($this->manager)
            ->post('/api/room-events/guests/'.$created['id'].'/id-proof', ['file' => $proof], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('data.stored', true);

        $this->actingAs($this->manager)
            ->getJson('/api/room-events/'.$event->id)
            ->assertOk()
            ->assertJsonMissingPath('data.guests.0.id_proof_path');

        $this->actingAs($this->manager)
            ->get('/api/room-events/guests/'.$created['id'].'/id-proof')
            ->assertOk();
    }

    public function test_whatsapp_fallback_never_claims_a_message_was_sent(): void
    {
        [$event, $room] = $this->inventory(capacity: 2);
        $guest = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'mobile' => '9876501234',
            'total_persons' => 2,
            'male_count' => 1,
            'female_count' => 1,
        ]);

        $allocation = app(RoomAllocationService::class)->allocate($guest, [
            'sharing_confirmed' => true,
            'rooms' => [['room_id' => $room->id, 'persons' => 2, 'male_count' => 1, 'female_count' => 1]],
        ], $this->manager);

        $this->actingAs($this->manager)
            ->getJson('/api/room-events/allocations/'.$allocation->id.'/whatsapp')
            ->assertOk()
            ->assertJsonPath('data.sent', false)
            ->assertJsonPath('data.status', 'manual_fallback');

        $this->actingAs($this->manager)
            ->getJson('/api/room-events/guests/'.$guest->id.'/whatsapp-id-reminder')
            ->assertOk()
            ->assertJsonPath('data.sent', false);
    }

    public function test_family_members_are_auto_allocated_into_the_same_room_when_capacity_allows(): void
    {
        [$event] = $this->inventory(capacity: 4);
        $first = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'name' => 'Asha Sharma',
            'family_group_name' => 'Sharma Family',
            'total_persons' => 2,
            'male_count' => 1,
            'female_count' => 1,
        ]);
        $second = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'name' => 'Rohit Sharma',
            'family_group_name' => 'Sharma Family',
            'total_persons' => 2,
            'male_count' => 1,
            'female_count' => 1,
        ]);

        $result = app(RoomAutoAllocationService::class)->allocateEvent($event, $this->manager);

        $this->assertSame(2, $result['allocated']);
        $this->assertSame(
            $first->fresh()->activeAllocation()?->rooms->first()?->room_id,
            $second->fresh()->activeAllocation()?->rooms->first()?->room_id
        );
    }

    public function test_reception_cannot_create_hotels_or_read_unassigned_events(): void
    {
        [$event] = $this->inventory(capacity: 2);
        $reception = User::factory()->create(['email' => 'rooms.reception@balaji.test']);
        $reception->assignRole(AdminModules::ROLE_ROOM_RECEPTION);

        $this->actingAs($reception)
            ->postJson('/api/room-events/hotels', ['name' => 'Blocked Hotel'])
            ->assertForbidden();

        $this->actingAs($reception)
            ->getJson('/api/room-events/'.$event->id)
            ->assertForbidden();
    }

    public function test_allocation_export_is_available_to_authorized_staff(): void
    {
        [$event, $room] = $this->inventory(capacity: 2);
        $guest = RoomEventGuest::factory()->create([
            'event_id' => $event->id,
            'total_persons' => 2,
            'male_count' => 1,
            'female_count' => 1,
        ]);
        app(RoomAllocationService::class)->allocate($guest, [
            'sharing_confirmed' => true,
            'rooms' => [['room_id' => $room->id, 'persons' => 2, 'male_count' => 1, 'female_count' => 1]],
        ], $this->manager);

        $this->actingAs($this->manager)
            ->get('/api/room-events/'.$event->id.'/allocations/export')
            ->assertOk();
    }

    /**
     * @return array{0: RoomEvent, 1: RoomHotelRoom}
     */
    private function inventory(int $capacity): array
    {
        $event = RoomEvent::factory()->create();
        $hotel = RoomHotel::factory()->create();
        $room = RoomHotelRoom::factory()->create([
            'hotel_id' => $hotel->id,
            'bed_capacity' => $capacity,
            'extra_bed_capacity' => 0,
        ]);
        RoomEventHotel::query()->create([
            'event_id' => $event->id,
            'hotel_id' => $hotel->id,
            'rooms_reserved' => 2,
        ]);

        return [$event, $room];
    }
}
