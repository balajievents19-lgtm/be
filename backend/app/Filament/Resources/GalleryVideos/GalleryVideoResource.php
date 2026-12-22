<?php

namespace App\Filament\Resources\GalleryVideos;

use App\Filament\Clusters\GalleryCluster;
use App\Filament\Concerns\DeniesRestrictedStaff;
use App\Filament\Resources\GalleryItems\Schemas\GalleryItemForm;
use App\Filament\Resources\GalleryItems\Tables\GalleryItemsTable;
use App\Filament\Resources\GalleryVideos\Pages\CreateGalleryVideo;
use App\Filament\Resources\GalleryVideos\Pages\EditGalleryVideo;
use App\Filament\Resources\GalleryVideos\Pages\ListGalleryVideos;
use App\Models\GalleryItem;
use App\Support\Staff\StaffEloquentScope;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class GalleryVideoResource extends Resource
{
    use DeniesRestrictedStaff;

    protected static ?string $model = GalleryItem::class;

    protected static ?string $cluster = GalleryCluster::class;

    protected static bool $shouldRegisterNavigation = false;

    public static function canAccess(): bool
    {
        return false;
    }

    protected static ?string $navigationLabel = 'Videos (legacy)';

    protected static ?string $modelLabel = 'Video';

    protected static ?string $pluralModelLabel = 'Videos';

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedVideoCamera;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return GalleryItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return GalleryItemsTable::configure($table);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()
            ->where(fn (Builder $query): Builder => $query
                ->whereNotNull('youtube_url')
                ->orWhereNotNull('vimeo_url'));
        $user = Auth::user();

        return $user ? StaffEloquentScope::galleryItems($query, $user) : $query;
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return static::getEloquentQuery();
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGalleryVideos::route('/'),
            'create' => CreateGalleryVideo::route('/create'),
            'edit' => EditGalleryVideo::route('/{record}/edit'),
        ];
    }
}
