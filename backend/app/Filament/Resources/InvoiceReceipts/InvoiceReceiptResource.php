<?php

namespace App\Filament\Resources\InvoiceReceipts;

use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\InvoiceReceipts\Pages\ListInvoiceReceipts;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\InvoiceReceipt;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoiceReceiptResource extends Resource
{
    protected static ?string $model = InvoiceReceipt::class;

    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Receipts (प्राप्ति)';

    protected static ?string $modelLabel = 'Receipt';

    protected static ?string $pluralModelLabel = 'Receipts';

    protected static ?int $navigationSort = 6;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $recordTitleAttribute = 'number';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('invoice.number')->label('Bill')->searchable(),
                TextColumn::make('invoice.customer_name')->label('Customer')->searchable(),
                TextColumn::make('receipt_date')->date()->sortable(),
                TextColumn::make('amount')->money('INR'),
                TextColumn::make('payment_method')
                    ->formatStateUsing(fn (InvoiceReceipt $record): string => $record->payment_method?->label() ?? ''),
                TextColumn::make('new_remaining_balance')->money('INR')->label('Balance after'),
            ])
            ->recordUrl(fn (InvoiceReceipt $record): string => InvoiceResource::getUrl('view', ['record' => $record->invoice_id]))
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoiceReceipts::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
