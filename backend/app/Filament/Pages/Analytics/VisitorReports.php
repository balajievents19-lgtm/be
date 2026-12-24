<?php

namespace App\Filament\Pages\Analytics;

use App\Support\Analytics\AnalyticsAccess;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Analytics\AnalyticsQueryService;
use BackedEnum;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class VisitorReports extends Page
{
    protected static string|BackedEnum|null $navigationIcon = null;

    protected static string|UnitEnum|null $navigationGroup = 'Analytics';

    protected static ?int $navigationSort = 3;

    protected static ?string $navigationLabel = 'Visitor Reports';

    protected static ?string $title = 'Visitor Reports';

    protected static ?string $slug = 'analytics/visitor-reports';

    protected string $view = 'filament.pages.analytics.visitor-reports';

    public string $reportType = 'daily';

    public string $fromDate = '';

    public string $toDate = '';

    public string $search = '';

    public int $page = 1;

    public int $perPage = 25;

    public static function canAccess(): bool
    {
        return AnalyticsAccess::canView(Auth::user());
    }

    public function mount(): void
    {
        $this->toDate = AnalyticsClock::today();
        $this->fromDate = AnalyticsClock::now()->subDays(29)->toDateString();
    }

    public function updatedReportType(): void
    {
        $this->page = 1;
    }

    public function updatedSearch(): void
    {
        $this->page = 1;
    }

    /**
     * @return array{rows: Collection<int, object>, total: int, last_page: int}
     */
    public function getReport(): array
    {
        $rows = app(AnalyticsQueryService::class)->reportRows(
            $this->reportType,
            $this->fromDate,
            $this->toDate,
            $this->search,
        );

        $total = $rows->count();
        $lastPage = max(1, (int) ceil($total / $this->perPage));
        $this->page = min(max(1, $this->page), $lastPage);

        return [
            'rows' => $rows->forPage($this->page, $this->perPage)->values(),
            'total' => $total,
            'last_page' => $lastPage,
        ];
    }

    public function nextPage(): void
    {
        $this->page++;
    }

    public function previousPage(): void
    {
        $this->page = max(1, $this->page - 1);
    }

    public function exportCsv(): StreamedResponse
    {
        $rows = app(AnalyticsQueryService::class)->reportRows(
            $this->reportType,
            $this->fromDate,
            $this->toDate,
            $this->search,
        );

        $filename = 'visitor-report-'.$this->reportType.'-'.AnalyticsClock::now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $handle = fopen('php://output', 'w');

            if ($handle === false) {
                return;
            }

            $headers = $this->csvHeaders();
            fputcsv($handle, $headers);

            foreach ($rows as $row) {
                fputcsv($handle, $this->csvRow($row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * @return list<string>
     */
    public function csvHeaders(): array
    {
        return match ($this->reportType) {
            'pages' => ['Page', 'Page views', 'Unique visitors', 'Average seconds'],
            'devices' => ['Device', 'Sessions', 'Unique visitors'],
            'referrers' => ['Referrer', 'Sessions', 'Unique visitors'],
            default => ['Period (IST)', 'Sessions', 'Unique visitors', 'Page views', 'Average session seconds'],
        };
    }

    /**
     * @return list<string|int|float>
     */
    public function csvRow(object $row): array
    {
        return match ($this->reportType) {
            'pages' => [$row->path, $row->page_views, $row->unique_visitors, round((float) $row->average_seconds, 1)],
            'devices' => [$row->device, $row->sessions, $row->unique_visitors],
            'referrers' => [$row->referrer, $row->sessions, $row->unique_visitors],
            default => [$row->period, $row->sessions, $row->unique_visitors, $row->page_views, round((float) $row->average_session_seconds, 1)],
        };
    }
}
