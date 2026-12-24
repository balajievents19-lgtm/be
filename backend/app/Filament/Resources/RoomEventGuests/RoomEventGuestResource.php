<?php

namespace App\Filament\Resources\RoomEventGuests;

use App\Enums\RoomGuestAllocationStatus;
use App\Enums\RoomGuestType;
use App\Enums\RoomSharingPreference;
use App\Filament\Clusters\RoomAllocationCluster;
use App\Filament\Resources\RoomEventGuests\Pages\CreateRoomEventGuest;
use App\Filament\Resources\RoomEventGuests\Pages\EditRoomEventGuest;
use App\Filament\Resources\RoomEventGuests\Pages\ListRoomEventGuests;
use App\Models\RoomEventGuest;
use App\Models\RoomHotelRoom;
use App\Support\RoomAllocation\RoomAllocationService;
use App\Support\RoomAllocation\RoomStayService;
use App\Support\RoomAllocation\RoomWhatsAppFallback;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

class RoomEventGuestResource extends Resource
{
    protected static ?string $model = RoomEventGuest::class;

    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Guests';

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('event_id')->relationship('event', 'name')->required()->searchable(),
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('mobile')->maxLength(30),
            TextInput::make('address')->maxLength(500),
            TextInput::make('family_group_name')->maxLength(255),
            TextInput::make('guest_reference_id')->maxLength(80),
            Select::make('guest_type')->options(RoomGuestType::options())->required(),
            TextInput::make('male_count')->numeric()->default(0),
            TextInput::make('female_count')->numeric()->default(0),
            TextInput::make('total_persons')->numeric()->required()->default(1),
            Select::make('sharing_preference')->options(RoomSharingPreference::options())->required(),
            DatePicker::make('arrival_date'),
            DatePicker::make('departure_date'),
            TextInput::make('id_proof_type')->maxLength(50),
            TextInput::make('id_proof_last4')->maxLength(8)->helperText('Store only the last 4 characters. Full ID numbers are not saved.'),
            FileUpload::make('id_proof_path')
                ->label('ID proof file')
                ->disk('local')
                ->directory('room-allocation/id-proofs')
                ->visibility('private')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                ->maxSize(4096),
            Toggle::make('id_checked'),
            Textarea::make('special_instructions')->columnSpanFull(),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('event.name')->searchable()->sortable(),
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('mobile')->searchable(),
                TextColumn::make('family_group_name')->searchable()->label('Family/group'),
                TextColumn::make('total_persons')->label('Persons'),
                TextColumn::make('allocation_status')->badge(),
                IconColumn::make('id_checked')->boolean(),
                TextColumn::make('checked_in_at')->timezone('Asia/Kolkata')->dateTime('d M Y H:i')->toggleable(),
            ])
            ->filters([
                SelectFilter::make('event_id')->relationship('event', 'name'),
                SelectFilter::make('allocation_status')->options(RoomGuestAllocationStatus::options()),
            ])
            ->recordActions([
                EditAction::make(),
                Action::make('allocate')
                    ->schema([
                        Select::make('room_id')
                            ->label('Room')
                            ->options(fn () => RoomHotelRoom::query()->with('hotel')->get()->mapWithKeys(
                                fn (RoomHotelRoom $room) => [$room->id => ($room->hotel?->name ?? 'Hotel').' / '.$room->room_number]
                            ))
                            ->searchable()
                            ->required(),
                        TextInput::make('persons')->numeric()->required()->default(1),
                    ])
                    ->action(function (RoomEventGuest $record, array $data): void {
                        try {
                            app(RoomAllocationService::class)->allocate($record, [
                                'sharing_confirmed' => true,
                                'change_reason' => $record->activeAllocation() ? 'Room transfer' : null,
                                'rooms' => [[
                                    'room_id' => (int) $data['room_id'],
                                    'persons' => (int) $data['persons'],
                                    'male_count' => min((int) $record->male_count, (int) $data['persons']),
                                    'female_count' => max(0, (int) $data['persons'] - min((int) $record->male_count, (int) $data['persons'])),
                                ]],
                            ], Auth::user());
                            Notification::make()->title('Room allocated')->success()->send();
                        } catch (ValidationException $exception) {
                            Notification::make()
                                ->title('Allocation blocked')
                                ->body(collect($exception->errors())->flatten()->first() ?: $exception->getMessage())
                                ->danger()
                                ->send();
                        } catch (\App\Support\RoomAllocation\RoomAllocationException $exception) {
                            Notification::make()->title('Allocation blocked')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('checkIn')
                    ->action(function (RoomEventGuest $record): void {
                        try {
                            app(RoomStayService::class)->checkIn($record, Auth::user());
                            Notification::make()->title('Guest checked in')->success()->send();
                        } catch (\App\Support\RoomAllocation\RoomAllocationException $exception) {
                            Notification::make()->title('Check-in blocked')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('checkOut')
                    ->action(function (RoomEventGuest $record): void {
                        try {
                            app(RoomStayService::class)->checkOut($record, Auth::user());
                            Notification::make()->title('Guest checked out')->success()->send();
                        } catch (\App\Support\RoomAllocation\RoomAllocationException $exception) {
                            Notification::make()->title('Check-out blocked')->body($exception->getMessage())->danger()->send();
                        }
                    }),
                Action::make('whatsappCheckIn')
                    ->label('Check-in WhatsApp')
                    ->url(fn (RoomEventGuest $record) => app(RoomWhatsAppFallback::class)->checkInUrl($record), true)
                    ->visible(fn (RoomEventGuest $record) => filled($record->mobile) && $record->checked_in_at !== null),
                Action::make('whatsappIdReminder')
                    ->label('ID reminder WhatsApp')
                    ->url(fn (RoomEventGuest $record) => app(RoomWhatsAppFallback::class)->missingIdReminderUrl($record), true)
                    ->visible(fn (RoomEventGuest $record) => filled($record->mobile) && ! $record->id_checked),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomEventGuests::route('/'),
            'create' => CreateRoomEventGuest::route('/create'),
            'edit' => EditRoomEventGuest::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('event');
        $user = Auth::user();
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('event', fn (Builder $event) => $event->visibleTo($user));
    }
}
