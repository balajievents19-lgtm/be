<?php

namespace App\Filament\Resources\PayableBills;

use App\Enums\PayableBillStatus;
use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\PayableBills\Pages\CreatePayableBill;
use App\Filament\Resources\PayableBills\Pages\ListPayableBills;
use App\Filament\Resources\PayableBills\Pages\ViewPayableBill;
use App\Models\PayableBill;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PayableBillResource extends Resource
{
    protected static ?string $model = PayableBill::class;

    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'Bills Payable';

    protected static ?string $modelLabel = 'Payable bill';

    protected static ?string $pluralModelLabel = 'Bills Payable';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('vendor_id')
                ->relationship('vendor', 'name')
                ->searchable()
                ->preload()
                ->required(),
            DatePicker::make('bill_date')->required()->default(now('Asia/Kolkata')->toDateString()),
            TextInput::make('vendor_bill_number')->maxLength(255),
            TextInput::make('amount')->numeric()->required()->minValue(0.01)->prefix('INR'),
            TextInput::make('description')->maxLength(255)->columnSpanFull(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('vendor.name')->searchable()->sortable(),
                TextColumn::make('bill_date')->date()->sortable(),
                TextColumn::make('amount')->money('INR'),
                TextColumn::make('paid_amount')->money('INR')->label('Paid'),
                TextColumn::make('balance')->money('INR'),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (PayableBill $record): string => $record->status?->label() ?? '')
                    ->color(fn (PayableBill $record): string => $record->status?->color() ?? 'gray'),
            ])
            ->filters([
                SelectFilter::make('status')->options(PayableBillStatus::options()),
            ])
            ->recordUrl(fn (PayableBill $record): string => static::getUrl('view', ['record' => $record]))
            ->defaultSort('id', 'desc');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPayableBills::route('/'),
            'create' => CreatePayableBill::route('/create'),
            'view' => ViewPayableBill::route('/{record}'),
        ];
    }
}
