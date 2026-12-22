<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AnalyticsSession extends Model
{
    protected $fillable = [
        'uuid',
        'analytics_visitor_id',
        'started_at',
        'last_activity_at',
        'current_path',
        'current_title',
        'referrer_domain',
        'device_type',
        'browser',
        'operating_system',
        'country_code',
        'page_view_count',
        'duration_seconds',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'page_view_count' => 'integer',
            'duration_seconds' => 'integer',
        ];
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(AnalyticsVisitor::class, 'analytics_visitor_id');
    }

    public function pageViews(): HasMany
    {
        return $this->hasMany(AnalyticsPageView::class)->orderBy('sequence');
    }

    public function scopeOnline(Builder $query): Builder
    {
        $seconds = max(1, (int) config('analytics.inactive_after_seconds', 60));

        return $query->where('last_activity_at', '>=', now()->subSeconds($seconds));
    }

    public function isOnline(): bool
    {
        $seconds = max(1, (int) config('analytics.inactive_after_seconds', 60));

        return $this->last_activity_at !== null
            && $this->last_activity_at->gte(now()->subSeconds($seconds));
    }

    public function approximateLocation(): string
    {
        $code = strtoupper((string) $this->country_code);

        return preg_match('/^[A-Z]{2}$/', $code) === 1 ? $code : 'Unavailable';
    }
}
