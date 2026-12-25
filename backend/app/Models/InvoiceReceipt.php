<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceReceipt extends Model
{
    protected $fillable = [
        'number',
        'invoice_id',
        'payment_id',
        'customer_id',
        'receipt_date',
        'amount',
        'amount_in_words',
        'payment_method',
        'payment_status',
        'previous_settled_amount',
        'new_remaining_balance',
        'pending_cheque_amount',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentRecordStatus::class,
            'previous_settled_amount' => 'decimal:2',
            'new_remaining_balance' => 'decimal:2',
            'pending_cheque_amount' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(InvoicePayment::class, 'payment_id');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
