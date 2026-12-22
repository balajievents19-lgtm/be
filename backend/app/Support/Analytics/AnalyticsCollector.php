<?php

namespace App\Support\Analytics;

use App\Models\AnalyticsPageView;
use App\Models\AnalyticsSession;
use App\Models\AnalyticsVisitor;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class AnalyticsCollector
{
    /**
     * @param  array{visitor_uuid: string, session_uuid: string, event: string, path: string, title?: string|null, referrer?: string|null}  $payload
     */
    public function collect(array $payload, Request $request): void
    {
        $path = $this->normalizePath($payload['path']);

        if ($this->isAdminPath($path)) {
            return;
        }

        $now = now();
        $agent = UserAgentParser::parse($request->userAgent());
        $country = $this->reliableCountryCode($request);
        $title = $this->clip((string) ($payload['title'] ?? ''), 200);
        $referrerDomain = $this->referrerDomain($payload['referrer'] ?? null);

        DB::transaction(function () use ($payload, $path, $now, $agent, $country, $title, $referrerDomain): void {
            $visitor = AnalyticsVisitor::query()->firstOrCreate(
                ['uuid' => $payload['visitor_uuid']],
                [
                    'first_seen_at' => $now,
                    'last_seen_at' => $now,
                ]
            );

            $visitor->forceFill(['last_seen_at' => $now])->save();

            $session = AnalyticsSession::query()->firstOrCreate(
                ['uuid' => $payload['session_uuid']],
                [
                    'analytics_visitor_id' => $visitor->id,
                    'started_at' => $now,
                    'last_activity_at' => $now,
                    'current_path' => $path,
                    'current_title' => $title !== '' ? $title : null,
                    'referrer_domain' => $referrerDomain,
                    'device_type' => $agent['device_type'],
                    'browser' => $agent['browser'],
                    'operating_system' => $agent['operating_system'],
                    'country_code' => $country,
                    'page_view_count' => 0,
                    'duration_seconds' => 0,
                ]
            );

            if ((int) $session->analytics_visitor_id !== (int) $visitor->id) {
                return;
            }

            $session->forceFill([
                'last_activity_at' => $now,
                'current_path' => $path,
                'current_title' => $title !== '' ? $title : $session->current_title,
                'device_type' => $session->device_type ?: $agent['device_type'],
                'browser' => $session->browser ?: $agent['browser'],
                'operating_system' => $session->operating_system ?: $agent['operating_system'],
                'country_code' => $session->country_code ?: $country,
                'referrer_domain' => $session->referrer_domain ?: $referrerDomain,
                'duration_seconds' => $this->secondsBetween($session->started_at, $now),
            ])->save();

            match ($payload['event']) {
                'page_view' => $this->recordPageView($session, $visitor, $path, $title, $now),
                'leave' => $this->closeOpenPage($session, $now),
                default => $this->touchOpenPage($session, $path, $now),
            };
        });
    }

    public function isAdminPath(string $path): bool
    {
        $normalized = strtolower($this->normalizePath($path));

        return $normalized === '/admin' || str_starts_with($normalized, '/admin/');
    }

    private function recordPageView(
        AnalyticsSession $session,
        AnalyticsVisitor $visitor,
        string $path,
        string $title,
        Carbon $now,
    ): void {
        $duplicateWindow = max(1, (int) config('analytics.duplicate_page_view_seconds', 3));

        $open = AnalyticsPageView::query()
            ->where('analytics_session_id', $session->id)
            ->whereNull('left_at')
            ->latest('id')
            ->first();

        if (
            $open !== null
            && $open->path === $path
            && $open->entered_at !== null
            && $open->entered_at->gte($now->copy()->subSeconds($duplicateWindow))
        ) {
            $open->forceFill([
                'last_seen_at' => $now,
                'title' => $title !== '' ? $title : $open->title,
                'duration_seconds' => $this->secondsBetween($open->entered_at, $now),
            ])->save();

            return;
        }

        if ($open !== null) {
            $this->closePage($open, $now);
        }

        $sequence = (int) AnalyticsPageView::query()
            ->where('analytics_session_id', $session->id)
            ->max('sequence') + 1;

        AnalyticsPageView::query()->create([
            'analytics_session_id' => $session->id,
            'analytics_visitor_id' => $visitor->id,
            'path' => $path,
            'title' => $title !== '' ? $title : null,
            'entered_at' => $now,
            'last_seen_at' => $now,
            'duration_seconds' => 0,
            'sequence' => $sequence,
        ]);

        $session->forceFill([
            'page_view_count' => (int) $session->page_view_count + 1,
        ])->save();
    }

    private function touchOpenPage(AnalyticsSession $session, string $path, Carbon $now): void
    {
        $open = AnalyticsPageView::query()
            ->where('analytics_session_id', $session->id)
            ->whereNull('left_at')
            ->latest('id')
            ->first();

        if ($open === null) {
            return;
        }

        if ($open->path !== $path) {
            return;
        }

        $open->forceFill([
            'last_seen_at' => $now,
            'duration_seconds' => $this->secondsBetween($open->entered_at, $now),
        ])->save();
    }

    private function closeOpenPage(AnalyticsSession $session, Carbon $now): void
    {
        $open = AnalyticsPageView::query()
            ->where('analytics_session_id', $session->id)
            ->whereNull('left_at')
            ->latest('id')
            ->first();

        if ($open !== null) {
            $this->closePage($open, $now);
        }
    }

    private function closePage(AnalyticsPageView $pageView, Carbon $now): void
    {
        $pageView->forceFill([
            'last_seen_at' => $now,
            'left_at' => $now,
            'duration_seconds' => $this->secondsBetween($pageView->entered_at, $now),
        ])->save();
    }

    private function normalizePath(string $path): string
    {
        $trimmed = trim($path);
        $withoutHash = explode('#', $trimmed, 2)[0] ?: '/';

        if ($withoutHash === '') {
            return '/';
        }

        return Str::limit($withoutHash, 500, '');
    }

    private function referrerDomain(?string $referrer): ?string
    {
        $value = trim((string) $referrer);

        if ($value === '') {
            return null;
        }

        $host = parse_url($value, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            $host = parse_url('https://'.$value, PHP_URL_HOST);
        }

        if (! is_string($host) || $host === '') {
            return null;
        }

        return Str::limit(strtolower($host), 190, '');
    }

    private function reliableCountryCode(Request $request): ?string
    {
        foreach (['CF-IPCountry', 'CloudFront-Viewer-Country', 'X-AppEngine-Country'] as $header) {
            $value = strtoupper(trim((string) $request->headers->get($header, '')));

            if (preg_match('/^[A-Z]{2}$/', $value) === 1 && ! in_array($value, ['XX', 'T1'], true)) {
                return $value;
            }
        }

        return null;
    }

    private function clip(string $value, int $max): string
    {
        return Str::limit(trim($value), $max, '');
    }

    private function secondsBetween(?Carbon $start, Carbon $end): int
    {
        if ($start === null) {
            return 0;
        }

        return max(0, $start->diffInSeconds($end));
    }
}
