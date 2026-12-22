<?php

namespace App\Filament\Resources\RoomHotels\Pages;

use App\Filament\Resources\RoomHotels\RoomHotelResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoomHotels extends ListRecords
{
    protected static string $resource = RoomHotelResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
