<?php

namespace App\Filament\Resources\RoomEventGuests\Pages;

use App\Filament\Resources\RoomEventGuests\RoomEventGuestResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoomEventGuests extends ListRecords
{
    protected static string $resource = RoomEventGuestResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
