<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\RoomAllocationCluster;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\RoomHotelRoom;
use App\Support\RoomAllocation\RoomOccupancyService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class RoomAllocationReports extends Page
{
    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Reports';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?string $slug = 'reports';

    protected string $view = 'filament.pages.room-allocation-reports';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('room_allocation.view');
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getOccupancyRows(): array
    {
        $occupancy = app(RoomOccupancyService::class);

        return RoomHotelRoom::query()
            ->with('hotel')
            ->orderBy('hotel_id')
            ->orderBy('room_number')
            ->get()
            ->map(fn (RoomHotelRoom $room): array => [
                'hotel' => $room->hotel?->name,
                'room' => $room->room_number,
                'type' => $room->room_type,
                'capacity' => $room->totalCapacity(),
                'occupied' => $occupancy->occupiedPersons($room->id, null, null),
                'available' => $occupancy->remainingCapacity($room, null, null),
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getMissingIdRows(): array
    {
        $user = Auth::user();

        return RoomEventGuest::query()
            ->with('event')
            ->whereHas('event', fn ($query) => $query->visibleTo($user))
            ->where('id_checked', false)
            ->orderBy('name')
            ->get()
            ->map(fn (RoomEventGuest $guest): array => [
                'event' => $guest->event?->name,
                'guest' => $guest->name,
                'mobile' => $guest->mobile,
                'id_proof_type' => $guest->id_proof_type,
            ])
            ->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getEventRows(): array
    {
        $user = Auth::user();

        return RoomEvent::query()
            ->visibleTo($user)
            ->withCount(['guests', 'allocations'])
            ->orderByDesc('id')
            ->get()
            ->map(fn (RoomEvent $event): array => [
                'event' => $event->name,
                'status' => $event->status?->value,
                'guests' => $event->guests_count,
                'allocations' => $event->allocations_count,
            ])
            ->all();
    }
}
