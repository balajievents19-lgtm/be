<?php

namespace App\Filament\Resources\RoomAllocations\Schemas;

use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomAllocationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Allocation')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('allocation_reference'),
                        TextEntry::make('status')->badge(),
                        TextEntry::make('event.name')->label('Event'),
                        TextEntry::make('guest.name')->label('Guest'),
                        TextEntry::make('guest.mobile')->label('Mobile')->placeholder('—'),
                        TextEntry::make('total_persons')->label('Persons'),
                        TextEntry::make('stay_from')->date()->placeholder('—'),
                        TextEntry::make('stay_to')->date()->placeholder('—'),
                        TextEntry::make('change_reason')->placeholder('—')->columnSpanFull(),
                        TextEntry::make('guest.checked_in_at')->label('Checked in')->timezone('Asia/Kolkata')->dateTime('d M Y H:i')->placeholder('—'),
                        TextEntry::make('guest.checked_out_at')->label('Checked out')->timezone('Asia/Kolkata')->dateTime('d M Y H:i')->placeholder('—'),
                    ]),
                Section::make('Rooms')
                    ->schema([
                        RepeatableEntry::make('rooms')
                            ->schema([
                                TextEntry::make('hotel.name')->label('Hotel')->placeholder('—'),
                                TextEntry::make('room.room_number')->label('Room')->placeholder('—'),
                                TextEntry::make('persons_assigned')->label('Persons'),
                            ])
                            ->columns(3),
                    ]),
                Section::make('History')
                    ->schema([
                        RepeatableEntry::make('audits')
                            ->schema([
                                TextEntry::make('created_at')->label('When')->timezone('Asia/Kolkata')->dateTime('d M Y H:i'),
                                TextEntry::make('action')->badge(),
                                TextEntry::make('user.name')->label('Staff')->placeholder('—'),
                                TextEntry::make('reason')->placeholder('—'),
                            ])
                            ->columns(4),
                    ]),
            ]);
    }
}
