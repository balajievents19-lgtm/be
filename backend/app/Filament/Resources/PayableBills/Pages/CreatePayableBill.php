<?php

namespace App\Filament\Resources\PayableBills\Pages;

use App\Filament\Resources\PayableBills\PayableBillResource;
use App\Support\Billing\PayableBillService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class CreatePayableBill extends CreateRecord
{
    protected static string $resource = PayableBillResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(PayableBillService::class)->create($data, Auth::user());
    }

    protected function getRedirectUrl(): string
    {
        return PayableBillResource::getUrl('view', ['record' => $this->getRecord()]);
    }
}
