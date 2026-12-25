<?php

namespace App\Filament\Resources\InvoiceReceipts\Pages;

use App\Filament\Resources\InvoiceReceipts\InvoiceReceiptResource;
use Filament\Resources\Pages\ListRecords;

class ListInvoiceReceipts extends ListRecords
{
    protected static string $resource = InvoiceReceiptResource::class;
}
