<?php

namespace App\Filament\Resources\RoomEventGuests\Pages;

use App\Filament\Resources\RoomEventGuests\RoomEventGuestResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoomEventGuest extends EditRecord
{
    protected static string $resource = RoomEventGuestResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
