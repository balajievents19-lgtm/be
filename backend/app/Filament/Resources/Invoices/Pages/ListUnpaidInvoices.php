<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListUnpaidInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected static ?string $navigationLabel = 'Unpaid Bills';

    protected static ?int $navigationSort = 2;

    protected static ?string $title = 'Unpaid Bills';

    protected function getTableQuery(): ?Builder
    {
        return parent::getTableQuery()
            ?->where('payment_status', InvoicePaymentStatus::Unpaid)
            ->where('document_status', InvoiceDocumentStatus::Issued);
    }
}
