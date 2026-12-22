<?php

namespace App\Filament\Resources\RoomEvents;

use App\Enums\RoomEventStatus;
use App\Filament\Clusters\RoomAllocationCluster;
use App\Filament\Resources\RoomEvents\Pages\CreateRoomEvent;
use App\Filament\Resources\RoomEvents\Pages\EditRoomEvent;
use App\Filament\Resources\RoomEvents\Pages\ListRoomEvents;
use App\Models\RoomEvent;
use App\Models\RoomEventHotel;
use App\Models\RoomHotel;
use App\Support\RoomAllocation\RoomAllocationReportService;
use App\Support\RoomAllocation\RoomAutoAllocationService;
use App\Support\RoomAllocation\RoomGuestExportService;
use App\Support\RoomAllocation\RoomGuestImportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class RoomEventResource extends Resource
{
    protected static ?string $model = RoomEvent::class;

    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Events';

    protected static ?string $modelLabel = 'Room event';

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('reference_number')->maxLength(80),
            DatePicker::make('arrival_date'),
            DatePicker::make('departure_date'),
            Select::make('status')->options(RoomEventStatus::options())->required()->default(RoomEventStatus::Draft->value),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('reference_number')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('arrival_date')->date(),
                TextColumn::make('departure_date')->date(),
                TextColumn::make('guests_count')->counts('guests')->label('Guests'),
            ])
            ->filters([
                SelectFilter::make('status')->options(RoomEventStatus::options()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('importGuests')
                    ->label('Import guests')
                    ->schema([
                        FileUpload::make('file')
                            ->label('CSV or Excel file')
                            ->required()
                            ->storeFiles(false),
                    ])
                    ->action(function (RoomEvent $record, array $data): void {
                        $file = $data['file'] ?? null;
                        if (! $file) {
                            return;
                        }
                        $result = app(RoomGuestImportService::class)->import($record, $file, Auth::user());
                        Notification::make()
                            ->title('Guest import finished')
                            ->body('Created '.$result['created'].', duplicates '.$result['duplicates'].', skipped '.$result['skipped'])
                            ->success()
                            ->send();
                    }),
                Action::make('exportGuests')
                    ->label('Export guests')
                    ->action(fn (RoomEvent $record) => app(RoomGuestExportService::class)->csv($record)),
                Action::make('exportAllocations')
                    ->label('Export allocations')
                    ->action(fn (RoomEvent $record) => app(RoomAllocationReportService::class)->allocationsCsv($record)),
                Action::make('attachHotel')
                    ->label('Attach hotel')
                    ->schema([
                        Select::make('hotel_id')
                            ->label('Hotel')
                            ->options(fn () => RoomHotel::query()->orderBy('name')->pluck('name', 'id'))
                            ->required()
                            ->searchable(),
                        TextInput::make('rooms_reserved')->numeric()->required()->default(1),
                    ])
                    ->action(function (RoomEvent $record, array $data): void {
                        RoomEventHotel::query()->updateOrCreate(
                            [
                                'event_id' => $record->id,
                                'hotel_id' => (int) $data['hotel_id'],
                            ],
                            [
                                'rooms_reserved' => (int) $data['rooms_reserved'],
                            ]
                        );
                        Notification::make()->title('Hotel attached to event')->success()->send();
                    }),
                Action::make('autoAllocate')
                    ->label('Auto allocate')
                    ->requiresConfirmation()
                    ->action(function (RoomEvent $record): void {
                        try {
                            $result = app(RoomAutoAllocationService::class)->allocateEvent($record, Auth::user());
                            Notification::make()
                                ->title('Automatic allocation finished')
                                ->body('Allocated '.$result['allocated'].', skipped '.$result['skipped'])
                                ->success()
                                ->send();
                        } catch (\App\Support\RoomAllocation\RoomAllocationException $exception) {
                            Notification::make()->title('Automatic allocation blocked')->body($exception->getMessage())->danger()->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomEvents::route('/'),
            'create' => CreateRoomEvent::route('/create'),
            'edit' => EditRoomEvent::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->withCount('guests');
        $user = Auth::user();

        return $user ? $query->visibleTo($user) : $query->whereRaw('1 = 0');
    }
}
