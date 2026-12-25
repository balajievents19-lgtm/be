<?php

namespace App\Filament\Resources\Invoices\Pages;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Filament\Resources\Invoices\InvoiceResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListPaidInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected static ?string $navigationLabel = 'Fully Paid Bills';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Fully Paid Bills';

    protected function getTableQuery(): ?Builder
    {
        return parent::getTableQuery()
            ?->where('payment_status', InvoicePaymentStatus::Paid)
            ->where('document_status', InvoiceDocumentStatus::Issued);
    }
}
