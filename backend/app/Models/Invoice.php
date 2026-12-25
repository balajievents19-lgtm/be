<?php

namespace App\Models;

use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    protected $fillable = [
        'number',
        'source_estimate_id',
        'source_estimate_number',
        'document_status',
        'payment_status',
        'invoice_date',
        'customer_id',
        'customer_name',
        'customer_mobile',
        'customer_address',
        'event_type_id',
        'event_name',
        'event_dates',
        'venue',
        'city',
        'payment_terms',
        'payment_schedule',
        'notes',
        'remarks',
        'discount_amount',
        'additional_charges',
        'tax_rate',
        'tax_label',
        'tax_amount',
        'subtotal',
        'grand_total',
        'settled_amount',
        'pending_cheque_amount',
        'remaining_balance',
        'currency',
        'issued_company_name',
        'issued_company_tagline',
        'issued_phone',
        'issued_email',
        'issued_address',
        'issued_website',
        'issued_logo_path',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'document_status' => InvoiceDocumentStatus::class,
            'payment_status' => InvoicePaymentStatus::class,
            'invoice_date' => 'date',
            'discount_amount' => 'decimal:2',
            'additional_charges' => 'decimal:2',
            'tax_rate' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'settled_amount' => 'decimal:2',
            'pending_cheque_amount' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
            'cancelled_at' => 'datetime',
        ];
    }

    public function sourceEstimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class, 'source_estimate_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('sort_order')->orderBy('id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(InvoicePayment::class)->orderBy('recorded_at')->orderBy('id');
    }

    public function receipts(): HasMany
    {
        return $this->hasMany(InvoiceReceipt::class)->orderBy('id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(BillingAudit::class)->latest();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isCancelled(): bool
    {
        return $this->document_status === InvoiceDocumentStatus::Cancelled;
    }
}
