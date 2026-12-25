<?php

namespace App\Filament\Resources\InvoiceReceipts;

use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\InvoiceReceipts\Pages\ListInvoiceReceipts;
use App\Filament\Resources\Invoices\InvoiceResource;
use App\Models\InvoiceReceipt;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class InvoiceReceiptResource extends Resource
{
    protected static ?string $model = InvoiceReceipt::class;

    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Payment Receipts';

    protected static ?string $modelLabel = 'Receipt';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static ?string $recordTitleAttribute = 'number';

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('invoice.number')->label('Invoice')->searchable(),
                TextColumn::make('invoice.customer_name')->label('Customer')->searchable(),
                TextColumn::make('amount')->money('INR'),
                TextColumn::make('payment_method')->formatStateUsing(fn (InvoiceReceipt $record): string => $record->payment_method?->label() ?? ''),
                TextColumn::make('payment_status')->formatStateUsing(fn (InvoiceReceipt $record): string => $record->payment_status?->label() ?? ''),
                TextColumn::make('receipt_date')->date()->sortable(),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('View')
                    ->url(fn (InvoiceReceipt $record): string => route('admin.receipts.pdf', $record))
                    ->openUrlInNewTab(),
                Action::make('download')
                    ->label('Download')
                    ->url(fn (InvoiceReceipt $record): string => route('admin.receipts.pdf', ['receipt' => $record, 'download' => 1]))
                    ->openUrlInNewTab(),
                Action::make('whatsapp')
                    ->label('WhatsApp')
                    ->url(function (InvoiceReceipt $record): string {
                        $mobile = preg_replace('/\D+/', '', (string) $record->invoice?->customer_mobile) ?: '';
                        $text = rawurlencode('Receipt '.$record->number.' for invoice '.$record->invoice?->number.' amount INR '.$record->amount);
                        $target = strlen($mobile) === 10 ? '91'.$mobile : $mobile;

                        return $target !== '' ? 'https://wa.me/'.$target.'?text='.$text : 'https://wa.me/?text='.$text;
                    })
                    ->openUrlInNewTab(),
                Action::make('invoice')
                    ->label('Invoice')
                    ->url(fn (InvoiceReceipt $record): string => InvoiceResource::getUrl('view', ['record' => $record->invoice_id])),
            ])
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
