<?php

namespace App\Support\Billing;

use App\Models\BillingAudit;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\InvoiceReceipt;
use App\Models\User;

final class BillingAuditor
{
    /**
     * @param  array<string, mixed>|null  $changes
     */
    public static function log(
        string $action,
        ?User $user = null,
        ?Invoice $invoice = null,
        ?Estimate $estimate = null,
        ?InvoicePayment $payment = null,
        ?InvoiceReceipt $receipt = null,
        ?string $reason = null,
        ?array $changes = null,
    ): void {
        BillingAudit::query()->create([
            'invoice_id' => $invoice?->id,
            'estimate_id' => $estimate?->id ?? $invoice?->source_estimate_id,
            'payment_id' => $payment?->id,
            'receipt_id' => $receipt?->id,
            'user_id' => $user?->id,
            'action' => $action,
            'reason' => $reason,
            'changes' => $changes,
        ]);
    }
}
