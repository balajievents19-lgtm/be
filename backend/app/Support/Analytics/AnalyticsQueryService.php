<?php

namespace App\Support\Analytics;

use App\Models\AnalyticsPageView;
use App\Models\AnalyticsSession;
use App\Models\AnalyticsVisitor;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class AnalyticsQueryService
{
    /**
     * @return array{active_visitors: int, unique_visitors_today: int, page_views_today: int, average_session_seconds: int}
     */
    public function liveSummary(): array
    {
        $todayStart = now()->startOfDay();

        return [
            'active_visitors' => AnalyticsSession::query()->online()->distinct('analytics_visitor_id')->count('analytics_visitor_id'),
            'unique_visitors_today' => AnalyticsVisitor::query()->where('last_seen_at', '>=', $todayStart)->count(),
            'page_views_today' => AnalyticsPageView::query()->where('entered_at', '>=', $todayStart)->count(),
            'average_session_seconds' => (int) round((float) AnalyticsSession::query()
                ->where('started_at', '>=', $todayStart)
                ->avg('duration_seconds')),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function sessionDetails(int $sessionId): ?array
    {
        $session = AnalyticsSession::query()
            ->with(['visitor', 'pageViews'])
            ->find($sessionId);

        if ($session === null) {
            return null;
        }

        return [
            'id' => $session->id,
            'visitor_uuid' => $session->visitor?->uuid,
            'session_uuid' => $session->uuid,
            'current_path' => $session->current_path,
            'device_type' => $session->device_type,
            'browser' => $session->browser,
            'operating_system' => $session->operating_system,
            'location' => $session->approximateLocation(),
            'referrer_domain' => $session->referrer_domain ?: 'Direct',
            'started_at' => $session->started_at,
            'last_activity_at' => $session->last_activity_at,
            'duration_seconds' => $session->duration_seconds,
            'online' => $session->isOnline(),
            'pages' => $session->pageViews->map(fn (AnalyticsPageView $page): array => [
                'path' => $page->path,
                'title' => $page->title,
                'entered_at' => $page->entered_at,
                'duration_seconds' => $page->duration_seconds,
                'sequence' => $page->sequence,
            ])->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function overview(?string $from, ?string $to): array
    {
        [$start, $end] = $this->range($from, $to);

        $sessions = AnalyticsSession::query()->whereBetween('started_at', [$start, $end]);
        $pageViews = AnalyticsPageView::query()->whereBetween('entered_at', [$start, $end]);

        $daily = AnalyticsPageView::query()
            ->selectRaw($this->dateExpression('entered_at').' as day')
            ->selectRaw('COUNT(*) as page_views')
            ->selectRaw('COUNT(DISTINCT analytics_visitor_id) as visitors')
            ->whereBetween('entered_at', [$start, $end])
            ->groupByRaw($this->dateExpression('entered_at'))
            ->orderBy('day')
            ->get();

        return [
            'from' => $start->toDateString(),
            'to' => $end->toDateString(),
            'total_visitors' => (clone $sessions)->count(),
            'unique_visitors' => (clone $sessions)->distinct('analytics_visitor_id')->count('analytics_visitor_id'),
            'page_views' => (clone $pageViews)->count(),
            'most_visited_pages' => AnalyticsPageView::query()
                ->select('path')
                ->selectRaw('COUNT(*) as views')
                ->selectRaw('COUNT(DISTINCT analytics_visitor_id) as visitors')
                ->whereBetween('entered_at', [$start, $end])
                ->groupBy('path')
                ->orderByDesc('views')
                ->limit(10)
                ->get(),
            'traffic_sources' => AnalyticsSession::query()
                ->selectRaw("COALESCE(NULLIF(referrer_domain, ''), 'Direct') as source")
                ->selectRaw('COUNT(*) as sessions')
                ->whereBetween('started_at', [$start, $end])
                ->groupByRaw("COALESCE(NULLIF(referrer_domain, ''), 'Direct')")
                ->orderByDesc('sessions')
                ->limit(10)
                ->get(),
            'devices' => AnalyticsSession::query()
                ->selectRaw("COALESCE(NULLIF(device_type, ''), 'Unknown') as device")
                ->selectRaw('COUNT(*) as sessions')
                ->whereBetween('started_at', [$start, $end])
                ->groupByRaw("COALESCE(NULLIF(device_type, ''), 'Unknown')")
                ->orderByDesc('sessions')
                ->get(),
            'daily_trends' => $daily,
            'source_label' => 'First-party analytics',
            'ga4_note' => 'Google Analytics 4 is a separate data source and is not mixed into these totals.',
        ];
    }

    /**
     * @return Collection<int, object>
     */
    public function reportRows(string $type, ?string $from, ?string $to, ?string $search = null): Collection
    {
        [$start, $end] = $this->range($from, $to);
        $search = trim((string) $search);

        return match ($type) {
            'weekly' => $this->periodRows('weekly', $start, $end, $search),
            'monthly' => $this->periodRows('monthly', $start, $end, $search),
            'pages' => $this->pageRows($start, $end, $search),
            'devices' => $this->deviceRows($start, $end, $search),
            'referrers' => $this->referrerRows($start, $end, $search),
            default => $this->periodRows('daily', $start, $end, $search),
        };
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function range(?string $from, ?string $to): array
    {
        $end = $to ? Carbon::parse($to)->endOfDay() : now()->endOfDay();
        $start = $from ? Carbon::parse($from)->startOfDay() : $end->copy()->subDays(29)->startOfDay();

        if ($start->gt($end)) {
            [$start, $end] = [$end->copy()->startOfDay(), $start->copy()->endOfDay()];
        }

        return [$start, $end];
    }

    public function formatDuration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $minutes = intdiv($seconds, 60);
        $remain = $seconds % 60;

        return sprintf('%d:%02d', $minutes, $remain);
    }

    /**
     * @return Collection<int, object>
     */
    private function periodRows(string $period, Carbon $start, Carbon $end, string $search): Collection
    {
        $expression = match ($period) {
            'weekly' => $this->weekExpression('started_at'),
            'monthly' => $this->monthExpression('started_at'),
            default => $this->dateExpression('started_at'),
        };

        $rows = AnalyticsSession::query()
            ->selectRaw("{$expression} as period")
            ->selectRaw('COUNT(*) as sessions')
            ->selectRaw('COUNT(DISTINCT analytics_visitor_id) as unique_visitors')
            ->selectRaw('COALESCE(SUM(page_view_count), 0) as page_views')
            ->selectRaw('COALESCE(AVG(duration_seconds), 0) as average_session_seconds')
            ->whereBetween('started_at', [$start, $end])
            ->groupByRaw($expression)
            ->orderByDesc('period')
            ->get();

        if ($search === '') {
            return $rows;
        }

        return $rows->filter(fn (object $row): bool => str_contains((string) $row->period, $search))->values();
    }

    /**
     * @return Collection<int, object>
     */
    private function pageRows(Carbon $start, Carbon $end, string $search): Collection
    {
        $query = AnalyticsPageView::query()
            ->select('path')
            ->selectRaw('COUNT(*) as page_views')
            ->selectRaw('COUNT(DISTINCT analytics_visitor_id) as unique_visitors')
            ->selectRaw('COALESCE(AVG(duration_seconds), 0) as average_seconds')
            ->whereBetween('entered_at', [$start, $end])
            ->groupBy('path')
            ->orderByDesc('page_views');

        if ($search !== '') {
            $query->where('path', 'like', '%'.$search.'%');
        }

        return $query->get();
    }

    /**
     * @return Collection<int, object>
     */
    private function deviceRows(Carbon $start, Carbon $end, string $search): Collection
    {
        $query = AnalyticsSession::query()
            ->selectRaw("COALESCE(NULLIF(device_type, ''), 'Unknown') as device")
            ->selectRaw('COUNT(*) as sessions')
            ->selectRaw('COUNT(DISTINCT analytics_visitor_id) as unique_visitors')
            ->whereBetween('started_at', [$start, $end])
            ->groupByRaw("COALESCE(NULLIF(device_type, ''), 'Unknown')")
            ->orderByDesc('sessions');

        $rows = $query->get();

        if ($search === '') {
            return $rows;
        }

        return $rows->filter(fn (object $row): bool => str_contains(strtolower((string) $row->device), strtolower($search)))->values();
    }

    /**
     * @return Collection<int, object>
     */
    private function referrerRows(Carbon $start, Carbon $end, string $search): Collection
    {
        $rows = AnalyticsSession::query()
            ->selectRaw("COALESCE(NULLIF(referrer_domain, ''), 'Direct') as referrer")
            ->selectRaw('COUNT(*) as sessions')
            ->selectRaw('COUNT(DISTINCT analytics_visitor_id) as unique_visitors')
            ->whereBetween('started_at', [$start, $end])
            ->groupByRaw("COALESCE(NULLIF(referrer_domain, ''), 'Direct')")
            ->orderByDesc('sessions')
            ->get();

        if ($search === '') {
            return $rows;
        }

        return $rows->filter(fn (object $row): bool => str_contains(strtolower((string) $row->referrer), strtolower($search)))->values();
    }

    private function dateExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "date({$column})"
            : "DATE({$column})";
    }

    private function weekExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%W', {$column})"
            : "DATE_FORMAT({$column}, '%x-%v')";
    }

    private function monthExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }
}
