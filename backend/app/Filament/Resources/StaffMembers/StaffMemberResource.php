<?php

namespace App\Filament\Resources\StaffMembers;

use App\Enums\StaffWageType;
use App\Filament\Clusters\StaffCluster;
use App\Filament\Resources\StaffMembers\Pages\CreateStaffMember;
use App\Filament\Resources\StaffMembers\Pages\EditStaffMember;
use App\Filament\Resources\StaffMembers\Pages\ListStaffMembers;
use App\Models\StaffMember;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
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

class StaffMemberResource extends Resource
{
    protected static ?string $model = StaffMember::class;

    protected static ?string $cluster = StaffCluster::class;

    protected static ?string $navigationLabel = 'Staff';

    protected static ?string $modelLabel = 'Staff member';

    protected static ?int $navigationSort = 1;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required()->maxLength(255),
            TextInput::make('phone')->maxLength(30),
            TextInput::make('role_title')->label('Work / role')->maxLength(255),
            Select::make('wage_type')->options(StaffWageType::options())->required(),
            TextInput::make('wage_amount')->label('Daily wage or monthly salary')->numeric()->required()->minValue(0)->prefix('INR'),
            DatePicker::make('joined_on'),
            Toggle::make('is_active')->default(true),
            Textarea::make('notes')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->searchable()->sortable(),
                TextColumn::make('phone'),
                TextColumn::make('role_title')->label('Role'),
                TextColumn::make('wage_type')
                    ->formatStateUsing(fn (StaffMember $record): string => $record->wage_type?->label() ?? ''),
                TextColumn::make('wage_amount')->money('INR')->label('Wage'),
                IconColumn::make('is_active')->boolean(),
            ])
            ->filters([
                SelectFilter::make('wage_type')->options(StaffWageType::options()),
            ])
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaffMembers::route('/'),
            'create' => CreateStaffMember::route('/create'),
            'edit' => EditStaffMember::route('/{record}/edit'),
        ];
    }
}
