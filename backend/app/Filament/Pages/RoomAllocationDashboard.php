<?php

namespace App\Filament\Pages;

use App\Filament\Clusters\RoomAllocationCluster;
use App\Models\RoomAllocation;
use App\Models\RoomEvent;
use App\Models\RoomEventGuest;
use App\Models\RoomHotel;
use App\Models\RoomHotelRoom;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class RoomAllocationDashboard extends Page
{
    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Dashboard';

    protected static ?int $navigationSort = 0;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?string $slug = 'dashboard';

    protected string $view = 'filament.pages.room-allocation-dashboard';

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user !== null && $user->can('room_allocation.view');
    }

    /**
     * @return array<string, int>
     */
    public function getStats(): array
    {
        $user = Auth::user();
        $events = RoomEvent::query()->visibleTo($user);

        return [
            'events' => (clone $events)->count(),
            'hotels' => RoomHotel::query()->count(),
            'rooms' => RoomHotelRoom::query()->count(),
            'guests' => RoomEventGuest::query()->whereHas('event', fn ($query) => $query->visibleTo($user))->count(),
            'allocations' => RoomAllocation::query()->whereHas('event', fn ($query) => $query->visibleTo($user))->count(),
            'checked_in' => RoomEventGuest::query()->whereHas('event', fn ($query) => $query->visibleTo($user))->whereNotNull('checked_in_at')->whereNull('checked_out_at')->count(),
            'missing_id' => RoomEventGuest::query()->whereHas('event', fn ($query) => $query->visibleTo($user))->where('id_checked', false)->count(),
        ];
    }
}
