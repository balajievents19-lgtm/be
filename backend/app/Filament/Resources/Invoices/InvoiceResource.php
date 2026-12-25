<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoicePaymentStatus;
use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ListPaidInvoices;
use App\Filament\Resources\Invoices\Pages\ListPartiallyPaidInvoices;
use App\Filament\Resources\Invoices\Pages\ListUnpaidInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Models\Invoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'All Bills';

    protected static ?string $modelLabel = 'Bill';

    protected static ?string $pluralModelLabel = 'Bills';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'number';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('source_estimate_number')->label('Estimate')->searchable(),
                TextColumn::make('customer_name')->searchable()->sortable(),
                TextColumn::make('customer_mobile')->searchable()->toggleable(),
                TextColumn::make('event_name')->searchable()->placeholder('—'),
                TextColumn::make('invoice_date')->date()->sortable(),
                TextColumn::make('grand_total')->money('INR')->sortable(),
                TextColumn::make('settled_amount')->money('INR')->label('Received'),
                TextColumn::make('pending_cheque_amount')->money('INR')->label('Pending cheque'),
                TextColumn::make('remaining_balance')->money('INR')->label('Balance'),
                TextColumn::make('payment_status')
                    ->badge()
                    ->formatStateUsing(fn (Invoice $record): string => $record->payment_status?->label() ?? '')
                    ->color(fn (Invoice $record): string => $record->payment_status?->color() ?? 'gray'),
                TextColumn::make('document_status')
                    ->badge()
                    ->formatStateUsing(fn (Invoice $record): string => $record->document_status?->label() ?? '')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('payment_status')->options(InvoicePaymentStatus::options()),
            ])
            ->recordUrl(fn (Invoice $record): string => static::getUrl('view', ['record' => $record]))
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInvoices::route('/'),
            'unpaid' => ListUnpaidInvoices::route('/unpaid'),
            'partial' => ListPartiallyPaidInvoices::route('/partial'),
            'paid' => ListPaidInvoices::route('/paid'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
