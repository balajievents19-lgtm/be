<?php

namespace App\Filament\Resources\RoomHotelRooms\Pages;

use App\Filament\Resources\RoomHotelRooms\RoomHotelRoomResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoomHotelRooms extends ListRecords
{
    protected static string $resource = RoomHotelRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
