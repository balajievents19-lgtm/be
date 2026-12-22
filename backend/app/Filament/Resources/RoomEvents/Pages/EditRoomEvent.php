<?php

namespace App\Filament\Resources\RoomEvents\Pages;

use App\Filament\Resources\RoomEvents\RoomEventResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditRoomEvent extends EditRecord
{
    protected static string $resource = RoomEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
