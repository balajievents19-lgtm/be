<?php

namespace App\Models;

use App\Enums\EstimateRateBasis;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = [
        'invoice_id',
        'sort_order',
        'name',
        'description',
        'qty',
        'rate',
        'days',
        'rate_basis',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'rate_basis' => EstimateRateBasis::class,
            'qty' => 'decimal:2',
            'rate' => 'decimal:2',
            'days' => 'decimal:2',
            'amount' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }
}
