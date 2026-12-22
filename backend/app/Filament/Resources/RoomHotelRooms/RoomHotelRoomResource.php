<?php

namespace App\Filament\Resources\RoomHotelRooms;

use App\Filament\Clusters\RoomAllocationCluster;
use App\Filament\Resources\RoomHotelRooms\Pages\CreateRoomHotelRoom;
use App\Filament\Resources\RoomHotelRooms\Pages\EditRoomHotelRoom;
use App\Filament\Resources\RoomHotelRooms\Pages\ListRoomHotelRooms;
use App\Models\RoomHotelRoom;
use App\Support\RoomAllocation\RoomOccupancyService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class RoomHotelRoomResource extends Resource
{
    protected static ?string $model = RoomHotelRoom::class;

    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Rooms';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedKey;

    protected static ?string $recordTitleAttribute = 'room_number';

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('hotel_id')->relationship('hotel', 'name')->required()->searchable(),
            TextInput::make('room_number')->required()->maxLength(50),
            TextInput::make('floor')->maxLength(50),
            TextInput::make('room_type')->default('standard')->maxLength(50),
            TextInput::make('bed_capacity')->numeric()->required()->default(2),
            TextInput::make('extra_bed_capacity')->numeric()->default(0),
            Toggle::make('is_active')->default(true),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('hotel.name')->searchable()->sortable(),
                TextColumn::make('room_number')->searchable()->sortable(),
                TextColumn::make('room_type'),
                TextColumn::make('bed_capacity')->label('Beds'),
                TextColumn::make('extra_bed_capacity')->label('Extra beds'),
                TextColumn::make('occupied')
                    ->label('Occupied')
                    ->state(fn (RoomHotelRoom $record): int => app(RoomOccupancyService::class)->occupiedPersons($record->id, null, null)),
                TextColumn::make('available')
                    ->label('Available')
                    ->state(fn (RoomHotelRoom $record): int => app(RoomOccupancyService::class)->remainingCapacity($record, null, null)),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('hotel_id')->relationship('hotel', 'name'),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomHotelRooms::route('/'),
            'create' => CreateRoomHotelRoom::route('/create'),
            'edit' => EditRoomHotelRoom::route('/{record}/edit'),
        ];
    }
}
