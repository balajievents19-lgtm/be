<?php

namespace App\Filament\Resources\PayableBills\Pages;

use App\Filament\Resources\PayableBills\PayableBillResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPayableBills extends ListRecords
{
    protected static string $resource = PayableBillResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add Payable Bill')];
    }
}
