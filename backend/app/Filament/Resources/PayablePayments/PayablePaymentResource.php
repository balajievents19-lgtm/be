<?php

namespace App\Filament\Resources\PayablePayments;

use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\PayableBills\PayableBillResource;
use App\Filament\Resources\PayablePayments\Pages\ListPayablePayments;
use App\Models\PayablePayment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PayablePaymentResource extends Resource
{
    protected static ?string $model = PayablePayment::class;

    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Payments (भुगतान)';

    protected static ?string $modelLabel = 'Payment';

    protected static ?string $pluralModelLabel = 'Payments';

    protected static ?int $navigationSort = 7;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowUpTray;

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bill.number')->label('Payable bill')->searchable(),
                TextColumn::make('bill.vendor.name')->label('Vendor')->searchable(),
                TextColumn::make('payment_date')->date()->sortable(),
                TextColumn::make('amount')->money('INR'),
                TextColumn::make('method')
                    ->formatStateUsing(fn (PayablePayment $record): string => $record->method?->label() ?? ''),
                TextColumn::make('reference')->placeholder('—'),
            ])
            ->recordUrl(fn (PayablePayment $record): string => PayableBillResource::getUrl('view', ['record' => $record->payable_bill_id]))
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayablePayments::route('/'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }
}
