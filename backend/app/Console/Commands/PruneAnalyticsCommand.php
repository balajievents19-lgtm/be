<?php

namespace App\Console\Commands;

use App\Models\AnalyticsPageView;
use App\Models\AnalyticsSession;
use App\Models\AnalyticsVisitor;
use Illuminate\Console\Command;

class PruneAnalyticsCommand extends Command
{
    protected $signature = 'analytics:prune';

    protected $description = 'Delete first-party analytics records older than the configured retention window.';

    public function handle(): int
    {
        $days = max(1, (int) config('analytics.retention_days', 90));
        $cutoff = now()->subDays($days);

        $pageViews = AnalyticsPageView::query()->where('entered_at', '<', $cutoff)->delete();
        $sessions = AnalyticsSession::query()->where('last_activity_at', '<', $cutoff)->delete();
        $visitors = AnalyticsVisitor::query()
            ->where('last_seen_at', '<', $cutoff)
            ->whereDoesntHave('sessions')
            ->delete();

        $this->info("Pruned analytics older than {$days} days: {$pageViews} page views, {$sessions} sessions, {$visitors} visitors.");

        return self::SUCCESS;
    }
}
