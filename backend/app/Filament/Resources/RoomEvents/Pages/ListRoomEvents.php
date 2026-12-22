<?php

namespace App\Filament\Resources\RoomEvents\Pages;

use App\Filament\Resources\RoomEvents\RoomEventResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListRoomEvents extends ListRecords
{
    protected static string $resource = RoomEventResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
