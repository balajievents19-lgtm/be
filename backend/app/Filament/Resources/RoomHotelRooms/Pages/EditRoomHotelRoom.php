<?php

namespace App\Filament\Resources\RoomHotelRooms\Pages;

use App\Filament\Resources\RoomHotelRooms\RoomHotelRoomResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoomHotelRoom extends EditRecord
{
    protected static string $resource = RoomHotelRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
