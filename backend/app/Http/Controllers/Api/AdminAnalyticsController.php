<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AnalyticsSession;
use App\Models\User;
use App\Support\Analytics\AnalyticsAccess;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Analytics\AnalyticsQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminAnalyticsController extends Controller
{
    public function live(Request $request, AnalyticsQueryService $analytics): JsonResponse
    {
        $this->authorizeAnalytics($request);

        $sessions = AnalyticsSession::query()
            ->with('visitor')
            ->where('last_activity_at', '>=', now()->subDay())
            ->latest('last_activity_at')
            ->limit(100)
            ->get()
            ->map(fn (AnalyticsSession $session): array => [
                'id' => $session->id,
                'visitor_uuid' => $session->visitor?->uuid,
                'current_path' => $session->current_path,
                'device_type' => $session->device_type,
                'browser' => $session->browser,
                'operating_system' => $session->operating_system,
                'location' => $session->approximateLocation(),
                'started_at' => AnalyticsClock::toIsoIst($session->started_at),
                'last_activity_at' => AnalyticsClock::toIsoIst($session->last_activity_at),
                'online' => $session->isOnline(),
            ]);

        return response()->json([
            'source' => 'first-party',
            'summary' => $analytics->liveSummary(),
            'visitors' => $sessions,
        ]);
    }

    public function overview(Request $request, AnalyticsQueryService $analytics): JsonResponse
    {
        $this->authorizeAnalytics($request);

        return response()->json([
            'source' => 'first-party',
            'overview' => $analytics->overview(
                $request->query('from'),
                $request->query('to'),
            ),
        ]);
    }

    public function reports(Request $request, AnalyticsQueryService $analytics): JsonResponse
    {
        $this->authorizeAnalytics($request);

        $type = (string) $request->query('type', 'daily');

        return response()->json([
            'source' => 'first-party',
            'type' => $type,
            'rows' => $analytics->reportRows(
                $type,
                $request->query('from'),
                $request->query('to'),
                $request->query('search'),
            ),
        ]);
    }

    public function session(Request $request, AnalyticsSession $analyticsSession, AnalyticsQueryService $analytics): JsonResponse
    {
        $this->authorizeAnalytics($request);

        $session = $analytics->sessionDetails($analyticsSession->id);

        if (is_array($session)) {
            $session['started_at'] = AnalyticsClock::toIsoIst($session['started_at'] ?? null);
            $session['last_activity_at'] = AnalyticsClock::toIsoIst($session['last_activity_at'] ?? null);
            $session['pages'] = array_map(function (array $page): array {
                $page['entered_at'] = AnalyticsClock::toIsoIst($page['entered_at'] ?? null);

                return $page;
            }, $session['pages'] ?? []);
        }

        return response()->json([
            'source' => 'first-party',
            'session' => $session,
        ]);
    }

    private function authorizeAnalytics(Request $request): void
    {
        $user = $request->user();

        abort_unless($user instanceof User && AnalyticsAccess::canView($user), 403);
    }
}
