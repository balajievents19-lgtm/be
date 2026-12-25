<?php

namespace App\Models;

use App\Enums\ChequeStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class InvoicePayment extends Model
{
    protected $fillable = [
        'invoice_id',
        'customer_id',
        'kind',
        'related_payment_id',
        'client_token',
        'amount',
        'method',
        'status',
        'cheque_status',
        'payment_date',
        'payment_time',
        'recorded_at',
        'payment_app',
        'utr',
        'payer_name',
        'payer_upi_id',
        'transaction_reference',
        'received_from',
        'cash_denominations',
        'cheque_number',
        'bank_name',
        'branch',
        'cheque_date',
        'account_holder',
        'description',
        'remarks',
        'attachment_path',
        'previous_settled_amount',
        'new_remaining_balance',
        'recorded_by',
    ];

    protected function casts(): array
    {
        return [
            'kind' => PaymentKind::class,
            'method' => PaymentMethod::class,
            'status' => PaymentRecordStatus::class,
            'cheque_status' => ChequeStatus::class,
            'amount' => 'decimal:2',
            'payment_date' => 'date',
            'cheque_date' => 'date',
            'recorded_at' => 'datetime',
            'previous_settled_amount' => 'decimal:2',
            'new_remaining_balance' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(InvoiceReceipt::class, 'payment_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function relatedPayment(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_payment_id');
    }

    public function isPendingCheque(): bool
    {
        return $this->method === PaymentMethod::Cheque
            && $this->kind === PaymentKind::Payment
            && $this->status === PaymentRecordStatus::PendingClearance;
    }
}
