<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsPageView extends Model
{
    protected $fillable = [
        'analytics_session_id',
        'analytics_visitor_id',
        'path',
        'title',
        'entered_at',
        'last_seen_at',
        'left_at',
        'duration_seconds',
        'sequence',
    ];

    protected function casts(): array
    {
        return [
            'entered_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'left_at' => 'datetime',
            'duration_seconds' => 'integer',
            'sequence' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AnalyticsSession::class, 'analytics_session_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(AnalyticsVisitor::class, 'analytics_visitor_id');
    }
}
