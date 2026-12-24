<?php

namespace App\Filament\Pages\Analytics;

use App\Models\AnalyticsSession;
use App\Support\Analytics\AnalyticsAccess;
use App\Support\Analytics\AnalyticsQueryService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class LiveVisitors extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Live Visitors';

    protected static ?string $title = 'Live Visitors';

    protected static ?string $slug = 'analytics/live-visitors';

    protected string $view = 'filament.pages.analytics.live-visitors';

    public ?int $selectedSessionId = null;

    public static function canAccess(): bool
    {
        return AnalyticsAccess::canView(Auth::user());
    }

    /**
     * @return array<string, mixed>
     */
    public function getSummary(): array
    {
        return app(AnalyticsQueryService::class)->liveSummary();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSelectedSession(): ?array
    {
        if ($this->selectedSessionId === null) {
            return null;
        }

        return app(AnalyticsQueryService::class)->sessionDetails($this->selectedSessionId);
    }

    public function formatDuration(int $seconds): string
    {
        return app(AnalyticsQueryService::class)->formatDuration($seconds);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AnalyticsSession::query()
                    ->with('visitor')
                    ->where('last_activity_at', '>=', now()->subDay())
            )
            ->poll('10s')
            ->defaultSort('last_activity_at', 'desc')
            ->striped()
            ->paginated([10, 25, 50])
            ->columns([
                TextColumn::make('visitor.uuid')
                    ->label('Anonymous Visitor ID')
                    ->searchable()
                    ->copyable()
                    ->limit(13)
                    ->tooltip(fn (AnalyticsSession $record): ?string => $record->visitor?->uuid),
                TextColumn::make('current_path')
                    ->label('Current Page')
                    ->searchable()
                    ->wrap()
                    ->limit(48),
                TextColumn::make('device_type')
                    ->label('Device Type')
                    ->badge(),
                TextColumn::make('browser')
                    ->label('Browser'),
                TextColumn::make('operating_system')
                    ->label('Operating System'),
                TextColumn::make('country_code')
                    ->label('Approximate Location')
                    ->placeholder('Unavailable')
                    ->formatStateUsing(fn (?string $state, AnalyticsSession $record): string => $record->approximateLocation()),
                TextColumn::make('started_at')
                    ->label('Session Start')
                    ->timezone('Asia/Kolkata')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('last_activity_at')
                    ->label('Last Active')
                    ->since()
                    ->sortable(),
                TextColumn::make('online')
                    ->label('Status')
                    ->badge()
                    ->state(fn (AnalyticsSession $record): string => $record->isOnline() ? 'Online' : 'Offline')
                    ->color(fn (string $state): string => $state === 'Online' ? 'success' : 'gray'),
            ])
            ->recordActions([
                Action::make('details')
                    ->label('Details')
                    ->action(function (AnalyticsSession $record): void {
                        $this->selectedSessionId = $record->id;
                    }),
            ]);
    }
}
