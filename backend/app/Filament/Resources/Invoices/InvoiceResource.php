<?php

namespace App\Filament\Resources\Invoices;

use App\Enums\InvoicePaymentStatus;
use App\Filament\Clusters\BillingCluster;
use App\Filament\Resources\Invoices\Pages\CreateInvoice;
use App\Filament\Resources\Invoices\Pages\ListInvoices;
use App\Filament\Resources\Invoices\Pages\ListPaidInvoices;
use App\Filament\Resources\Invoices\Pages\ListPartiallyPaidInvoices;
use App\Filament\Resources\Invoices\Pages\ListUnpaidInvoices;
use App\Filament\Resources\Invoices\Pages\ViewInvoice;
use App\Models\Invoice;
use BackedEnum;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;

class InvoiceResource extends Resource
{
    protected static ?string $model = Invoice::class;

    protected static ?string $cluster = BillingCluster::class;

    protected static ?string $navigationLabel = 'All Bills';

    protected static ?string $modelLabel = 'Bill';

    protected static ?string $pluralModelLabel = 'Bills';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $recordTitleAttribute = 'number';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('customer_name')->required()->maxLength(255),
            TextInput::make('customer_mobile')->required()->maxLength(30),
            TextInput::make('customer_address')->maxLength(255),
            DatePicker::make('invoice_date')->required()->default(now('Asia/Kolkata')->toDateString()),
            TextInput::make('event_name')->maxLength(255),
            TextInput::make('event_dates')->maxLength(255),
            TextInput::make('venue')->maxLength(255),
            TextInput::make('city')->maxLength(255),
            Repeater::make('lines')
                ->label('Bill items')
                ->minItems(1)
                ->defaultItems(1)
                ->schema([
                    TextInput::make('name')->required()->maxLength(255),
                    TextInput::make('qty')->numeric()->required()->default(1)->minValue(0.01),
                    TextInput::make('rate')->numeric()->required()->minValue(0)->prefix('INR'),
                    TextInput::make('description')->maxLength(255),
                ])
                ->columns(4)
                ->columnSpanFull()
                ->addActionLabel('Add item'),
            TextInput::make('discount_amount')->numeric()->minValue(0)->prefix('INR')->default(0),
            TextInput::make('additional_charges')->numeric()->minValue(0)->prefix('INR')->default(0),
            TextInput::make('tax_rate')->label('Tax %')->numeric()->minValue(0)->suffix('%')->default(0),
            TextInput::make('tax_label')->maxLength(50),
            Textarea::make('payment_terms')->columnSpanFull(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('number')->searchable()->sortable(),
                TextColumn::make('source_estimate_number')->label('Estimate')->searchable()->placeholder('Direct bill'),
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
            'create' => CreateInvoice::route('/create'),
            'unpaid' => ListUnpaidInvoices::route('/unpaid'),
            'partial' => ListPartiallyPaidInvoices::route('/partial'),
            'paid' => ListPaidInvoices::route('/paid'),
            'view' => ViewInvoice::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return Auth::user()?->can('billing.create') ?? false;
    }
}
