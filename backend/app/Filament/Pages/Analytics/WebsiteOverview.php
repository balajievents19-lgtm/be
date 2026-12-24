<?php

namespace App\Filament\Pages\Analytics;

use App\Support\Analytics\AnalyticsAccess;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Analytics\AnalyticsQueryService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class WebsiteOverview extends Page
{
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Website Overview';

    protected static ?string $title = 'Website Overview';

    protected static ?string $slug = 'analytics/website-overview';

    protected string $view = 'filament.pages.analytics.website-overview';

    public string $fromDate = '';

    public string $toDate = '';

    public static function canAccess(): bool
    {
        return AnalyticsAccess::canView(Auth::user());
    }

    public function mount(): void
    {
        $this->toDate = AnalyticsClock::today();
        $this->fromDate = AnalyticsClock::now()->subDays(29)->toDateString();
    }

    /**
     * @return array<string, mixed>
     */
    public function getOverview(): array
    {
        return app(AnalyticsQueryService::class)->overview($this->fromDate, $this->toDate);
    }

    public function formatDuration(int $seconds): string
    {
        return app(AnalyticsQueryService::class)->formatDuration($seconds);
    }
}
