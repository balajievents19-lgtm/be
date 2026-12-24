<?php

namespace App\Filament\Resources\RoomAllocations;

use App\Filament\Clusters\RoomAllocationCluster;
use App\Filament\Resources\RoomAllocations\Pages\ListRoomAllocations;
use App\Filament\Resources\RoomAllocations\Pages\ViewRoomAllocation;
use App\Filament\Resources\RoomAllocations\Schemas\RoomAllocationInfolist;
use App\Models\RoomAllocation;
use App\Support\RoomAllocation\RoomWhatsAppFallback;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class RoomAllocationResource extends Resource
{
    protected static ?string $model = RoomAllocation::class;

    protected static ?string $cluster = RoomAllocationCluster::class;

    protected static ?string $navigationLabel = 'Allocations';

    protected static ?int $navigationSort = 5;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $recordTitleAttribute = 'allocation_reference';

    protected static string|UnitEnum|null $navigationGroup = null;

    public static function infolist(Schema $schema): Schema
    {
        return RoomAllocationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('allocation_reference')->searchable()->sortable(),
                TextColumn::make('event.name')->searchable(),
                TextColumn::make('guest.name')->searchable(),
                TextColumn::make('status')->badge(),
                TextColumn::make('total_persons'),
                TextColumn::make('stay_from')->date(),
                TextColumn::make('stay_to')->date(),
            ])
            ->filters([
                SelectFilter::make('event_id')->relationship('event', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('whatsapp')
                    ->label('Open WhatsApp')
                    ->url(fn (RoomAllocation $record) => app(RoomWhatsAppFallback::class)->allocationUrl($record), true)
                    ->visible(fn (RoomAllocation $record) => filled($record->guest?->mobile)),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListRoomAllocations::route('/'),
            'view' => ViewRoomAllocation::route('/{record}'),
        ];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['event', 'guest', 'rooms.hotel', 'rooms.room', 'audits.user']);
        $user = Auth::user();
        if ($user === null) {
            return $query->whereRaw('1 = 0');
        }

        return $query->whereHas('event', fn (Builder $event) => $event->visibleTo($user));
    }
}
