<?php

namespace App\Filament\Resources\RoomHotels\Pages;

use App\Filament\Resources\RoomHotels\RoomHotelResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoomHotel extends EditRecord
{
    protected static string $resource = RoomHotelResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
