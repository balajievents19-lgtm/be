<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPartiallyPaidInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected static ?string $navigationLabel = 'Partially Paid Bills';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Partially Paid Bills';

    protected function getTableQuery(): ?Builder
    {
        return parent::getTableQuery()
            ?->where('payment_status', InvoicePaymentStatus::PartiallyPaid)
            ->where('document_status', InvoiceDocumentStatus::Issued);
    }
}
