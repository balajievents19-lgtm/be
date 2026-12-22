<?php

namespace App\Filament\Resources\RoomHotels;

use App\Filament\Clusters\RoomAllocationCluster;
use App\Filament\Resources\RoomHotels\Pages\CreateRoomHotel;
use App\Filament\Resources\RoomHotels\Pages\EditRoomHotel;
use App\Filament\Resources\RoomHotels\Pages\ListRoomHotels;
use App\Models\RoomHotel;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class RoomHotelResource extends Resource
{
    protected static ?string $model = RoomHotel::class;

    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Hotels';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('address')->maxLength(255),
            TextInput::make('contact_person')->maxLength(255),
            TextInput::make('contact_number')->maxLength(30),
            Toggle::make('is_active')->default(true),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('contact_person')->searchable(),
                TextColumn::make('contact_number'),
                TextColumn::make('rooms_count')->counts('rooms')->label('Rooms'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomHotels::route('/'),
            'create' => CreateRoomHotel::route('/create'),
            'edit' => EditRoomHotel::route('/{record}/edit'),
        ];
    }
}
