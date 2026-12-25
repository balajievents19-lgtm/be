<?php

namespace App\Support\Billing;

use App\Enums\ChequeStatus;
use App\Enums\InvoiceDocumentStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PaymentRecordStatus;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\InvoiceReceipt;
use App\Models\User;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Estimates\EstimateMoney;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class InvoicePaymentService
{
    public function __construct(
        private readonly BillingNumberGenerator $numbers,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function record(Invoice $invoice, array $data, User $user): InvoicePayment
    {
        return DB::transaction(function () use ($invoice, $data, $user): InvoicePayment {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($locked);

            $token = filled($data['client_token'] ?? null) ? (string) $data['client_token'] : null;
            if ($token !== null) {
                $existing = InvoicePayment::query()
                    ->where('invoice_id', $locked->id)
                    ->where('client_token', $token)
                    ->first();
                if ($existing !== null) {
                    return $existing->load('receipt');
                }
            }

            $amount = $this->requirePositiveAmount($data['amount'] ?? null);
            $method = PaymentMethod::tryFrom((string) ($data['method'] ?? ''));
            if ($method === null) {
                throw ValidationException::withMessages(['method' => 'Select a payment method.']);
            }

            $paymentDate = (string) ($data['payment_date'] ?? '');
            if ($paymentDate === '') {
                throw ValidationException::withMessages(['payment_date' => 'Payment date is required.']);
            }

            $locked->load('payments');
            $before = InvoiceBalance::calculate($locked);
            if (EstimateMoney::compare($amount, $before['unallocated_balance']) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot exceed the remaining unallocated balance.',
                ]);
            }

            $isCheque = $method === PaymentMethod::Cheque;
            $chequeStatus = $isCheque
                ? (ChequeStatus::tryFrom((string) ($data['cheque_status'] ?? '')) ?? ChequeStatus::Received)
                : null;
            if ($isCheque && $chequeStatus !== null && ! $chequeStatus->isPending() && $chequeStatus !== ChequeStatus::Cleared) {
                $chequeStatus = ChequeStatus::Received;
            }

            $status = $isCheque
                ? ($chequeStatus === ChequeStatus::Cleared ? PaymentRecordStatus::Cleared : PaymentRecordStatus::PendingClearance)
                : PaymentRecordStatus::Recorded;

            $attachment = $this->storeAttachment($data['attachment'] ?? null);

            $payment = InvoicePayment::query()->create([
                'invoice_id' => $locked->id,
                'customer_id' => $locked->customer_id,
                'kind' => PaymentKind::Payment,
                'client_token' => $token,
                'amount' => $amount,
                'method' => $method,
                'status' => $status,
                'cheque_status' => $chequeStatus,
                'payment_date' => $paymentDate,
                'payment_time' => filled($data['payment_time'] ?? null) ? $data['payment_time'] : null,
                'recorded_at' => now(),
                'payment_app' => $data['payment_app'] ?? ($method === PaymentMethod::PhonePe ? 'phonepe' : null),
                'utr' => $this->nullableString($data['utr'] ?? null),
                'payer_name' => $this->nullableString($data['payer_name'] ?? null),
                'payer_upi_id' => $this->nullableString($data['payer_upi_id'] ?? null),
                'transaction_reference' => $this->nullableString($data['transaction_reference'] ?? $data['reference_number'] ?? null),
                'received_from' => $this->nullableString($data['received_from'] ?? null),
                'cash_denominations' => $this->nullableString($data['cash_denominations'] ?? null),
                'cheque_number' => $this->nullableString($data['cheque_number'] ?? null),
                'bank_name' => $this->nullableString($data['bank_name'] ?? null),
                'branch' => $this->nullableString($data['branch'] ?? null),
                'cheque_date' => filled($data['cheque_date'] ?? null) ? $data['cheque_date'] : null,
                'account_holder' => $this->nullableString($data['account_holder'] ?? null),
                'description' => $this->nullableString($data['description'] ?? null),
                'remarks' => $this->nullableString($data['remarks'] ?? null),
                'attachment_path' => $attachment,
                'previous_settled_amount' => $before['settled_amount'],
                'recorded_by' => $user->id,
            ]);

            $locked = InvoiceBalance::refresh($locked->fresh(['payments']) ?? $locked);
            $payment->new_remaining_balance = $locked->remaining_balance;
            $payment->save();

            $receipt = $this->issueReceipt($locked, $payment, $user);

            BillingAuditor::log('payment_created', $user, $locked, payment: $payment, receipt: $receipt, changes: [
                'amount' => $amount,
                'method' => $method->value,
                'status' => $status->value,
            ]);

            return $payment->fresh(['receipt']) ?? $payment;
        });
    }

    public function markChequeDeposited(InvoicePayment $payment, User $user, ?string $reason = null): InvoicePayment
    {
        return $this->updateCheque($payment, $user, ChequeStatus::Deposited, PaymentRecordStatus::PendingClearance, 'cheque_deposited', $reason);
    }

    public function markChequeCleared(InvoicePayment $payment, User $user, ?string $reason = null): InvoicePayment
    {
        return DB::transaction(function () use ($payment, $user, $reason): InvoicePayment {
            $lockedPayment = InvoicePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($invoice);
            $this->assertPendingCheque($lockedPayment);

            $lockedPayment->cheque_status = ChequeStatus::Cleared;
            $lockedPayment->status = PaymentRecordStatus::Cleared;
            $lockedPayment->save();

            $invoice = InvoiceBalance::refresh($invoice->fresh(['payments']) ?? $invoice);
            $lockedPayment->new_remaining_balance = $invoice->remaining_balance;
            $lockedPayment->save();

            if ($lockedPayment->receipt !== null) {
                $lockedPayment->receipt->payment_status = PaymentRecordStatus::Cleared;
                $lockedPayment->receipt->new_remaining_balance = $invoice->remaining_balance;
                $lockedPayment->receipt->pending_cheque_amount = $invoice->pending_cheque_amount;
                $lockedPayment->receipt->save();
            }

            BillingAuditor::log('cheque_cleared', $user, $invoice, payment: $lockedPayment, reason: $reason);

            return $lockedPayment->fresh(['receipt']) ?? $lockedPayment;
        });
    }

    public function markChequeBounced(InvoicePayment $payment, User $user, ?string $reason = null): InvoicePayment
    {
        return DB::transaction(function () use ($payment, $user, $reason): InvoicePayment {
            $lockedPayment = InvoicePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($invoice);

            if ($lockedPayment->method !== PaymentMethod::Cheque || $lockedPayment->kind !== PaymentKind::Payment) {
                throw ValidationException::withMessages(['payment' => 'Only a cheque payment can be marked bounced.']);
            }
            if (in_array($lockedPayment->status, [PaymentRecordStatus::Bounced, PaymentRecordStatus::Cancelled], true)) {
                throw ValidationException::withMessages(['payment' => 'This cheque is already closed.']);
            }

            $wasCleared = $lockedPayment->status === PaymentRecordStatus::Cleared;
            $lockedPayment->cheque_status = ChequeStatus::Bounced;
            $lockedPayment->status = PaymentRecordStatus::Bounced;
            $lockedPayment->save();

            $reversal = null;
            if ($wasCleared) {
                $reversal = InvoicePayment::query()->create([
                    'invoice_id' => $invoice->id,
                    'customer_id' => $invoice->customer_id,
                    'kind' => PaymentKind::Reversal,
                    'related_payment_id' => $lockedPayment->id,
                    'amount' => $lockedPayment->amount,
                    'method' => PaymentMethod::Cheque,
                    'status' => PaymentRecordStatus::Reversed,
                    'cheque_status' => ChequeStatus::Bounced,
                    'payment_date' => AnalyticsClock::today(),
                    'recorded_at' => now(),
                    'remarks' => $reason ?: 'Cheque bounce reversal',
                    'previous_settled_amount' => $invoice->settled_amount,
                    'recorded_by' => $user->id,
                ]);
            }

            $invoice = InvoiceBalance::refresh($invoice->fresh(['payments']) ?? $invoice);
            if ($reversal !== null) {
                $reversal->new_remaining_balance = $invoice->remaining_balance;
                $reversal->save();
            }

            BillingAuditor::log('cheque_bounced', $user, $invoice, payment: $lockedPayment, reason: $reason, changes: [
                'was_cleared' => $wasCleared,
                'reversal_id' => $reversal?->id,
            ]);

            return $lockedPayment->fresh() ?? $lockedPayment;
        });
    }

    public function reverse(InvoicePayment $payment, User $user, string $reason): InvoicePayment
    {
        return DB::transaction(function () use ($payment, $user, $reason): InvoicePayment {
            $lockedPayment = InvoicePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($invoice);

            if ($lockedPayment->kind !== PaymentKind::Payment || ! $lockedPayment->status?->countsAsSettled()) {
                throw ValidationException::withMessages(['payment' => 'Only a settled payment can be reversed.']);
            }

            $already = InvoicePayment::query()
                ->where('related_payment_id', $lockedPayment->id)
                ->where('kind', PaymentKind::Reversal)
                ->exists();
            if ($already) {
                throw ValidationException::withMessages(['payment' => 'This payment already has a reversal.']);
            }

            $lockedPayment->status = PaymentRecordStatus::Reversed;
            $lockedPayment->save();

            $reversal = InvoicePayment::query()->create([
                'invoice_id' => $invoice->id,
                'customer_id' => $invoice->customer_id,
                'kind' => PaymentKind::Reversal,
                'related_payment_id' => $lockedPayment->id,
                'amount' => $lockedPayment->amount,
                'method' => $lockedPayment->method,
                'status' => PaymentRecordStatus::Reversed,
                'payment_date' => AnalyticsClock::today(),
                'recorded_at' => now(),
                'remarks' => $reason,
                'previous_settled_amount' => $invoice->settled_amount,
                'recorded_by' => $user->id,
            ]);

            $invoice = InvoiceBalance::refresh($invoice->fresh(['payments']) ?? $invoice);
            $reversal->new_remaining_balance = $invoice->remaining_balance;
            $reversal->save();

            BillingAuditor::log('payment_reversed', $user, $invoice, payment: $lockedPayment, reason: $reason, changes: [
                'reversal_id' => $reversal->id,
            ]);

            return $reversal;
        });
    }

    public function cancelInvoice(Invoice $invoice, User $user, string $reason): Invoice
    {
        return DB::transaction(function () use ($invoice, $user, $reason): Invoice {
            $locked = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $locked->load('payments');
            if ($locked->isCancelled()) {
                throw ValidationException::withMessages(['invoice' => 'This invoice is already cancelled.']);
            }
            if ($locked->payments->isNotEmpty()) {
                throw ValidationException::withMessages(['invoice' => 'An invoice with payment history cannot be cancelled. Reverse or bounce the payments first.']);
            }

            $locked->document_status = InvoiceDocumentStatus::Cancelled;
            $locked->cancelled_at = now();
            $locked->cancelled_by = $user->id;
            $locked->cancellation_reason = $reason;
            $locked->save();

            BillingAuditor::log('invoice_cancelled', $user, $locked, reason: $reason);

            return $locked;
        });
    }

    private function issueReceipt(Invoice $invoice, InvoicePayment $payment, User $user): InvoiceReceipt
    {
        $existing = InvoiceReceipt::query()->where('payment_id', $payment->id)->first();
        if ($existing !== null) {
            return $existing;
        }

        $receipt = InvoiceReceipt::query()->create([
            'number' => $this->numbers->nextReceipt(),
            'invoice_id' => $invoice->id,
            'payment_id' => $payment->id,
            'customer_id' => $invoice->customer_id,
            'receipt_date' => AnalyticsClock::today(),
            'amount' => $payment->amount,
            'amount_in_words' => AmountInWords::rupees((string) $payment->amount),
            'payment_method' => $payment->method,
            'payment_status' => $payment->status,
            'previous_settled_amount' => $payment->previous_settled_amount,
            'new_remaining_balance' => $invoice->remaining_balance,
            'pending_cheque_amount' => $invoice->pending_cheque_amount,
            'issued_by' => $user->id,
        ]);

        BillingAuditor::log('receipt_generated', $user, $invoice, payment: $payment, receipt: $receipt, changes: [
            'receipt_number' => $receipt->number,
        ]);

        return $receipt;
    }

    private function updateCheque(
        InvoicePayment $payment,
        User $user,
        ChequeStatus $chequeStatus,
        PaymentRecordStatus $status,
        string $action,
        ?string $reason,
    ): InvoicePayment {
        return DB::transaction(function () use ($payment, $user, $chequeStatus, $status, $action, $reason): InvoicePayment {
            $lockedPayment = InvoicePayment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $invoice = Invoice::query()->whereKey($lockedPayment->invoice_id)->lockForUpdate()->firstOrFail();
            $this->assertOpen($invoice);
            $this->assertPendingCheque($lockedPayment);

            $lockedPayment->cheque_status = $chequeStatus;
            $lockedPayment->status = $status;
            $lockedPayment->save();

            BillingAuditor::log($action, $user, $invoice, payment: $lockedPayment, reason: $reason);

            return $lockedPayment->fresh() ?? $lockedPayment;
        });
    }

    private function assertOpen(Invoice $invoice): void
    {
        if ($invoice->isCancelled()) {
            throw ValidationException::withMessages(['invoice' => 'Cancelled invoices cannot accept financial changes.']);
        }
    }

    private function assertPendingCheque(InvoicePayment $payment): void
    {
        if (! $payment->isPendingCheque()) {
            throw ValidationException::withMessages(['payment' => 'Only a received or deposited cheque can change clearance status.']);
        }
    }

    private function requirePositiveAmount(mixed $value): string
    {
        try {
            $amount = EstimateMoney::of(is_scalar($value) ? (string) $value : null);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['amount' => 'Enter a valid payment amount.']);
        }

        if (EstimateMoney::compare($amount, '0') <= 0) {
            throw ValidationException::withMessages(['amount' => 'Payment amount must be greater than zero.']);
        }

        return $amount;
    }

    private function nullableString(mixed $value): ?string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            return null;
        }

        $trimmed = trim((string) $value);

        return $trimmed === '' ? null : $trimmed;
    }

    private function storeAttachment(mixed $file): ?string
    {
        if (is_string($file) && $file !== '') {
            $normalized = str_replace('\\', '/', $file);
            if (! str_starts_with($normalized, 'billing-attachments/') || str_contains($normalized, '..')) {
                throw ValidationException::withMessages([
                    'attachment' => 'Upload a payment proof file.',
                ]);
            }

            return $normalized;
        }

        if (! $file instanceof UploadedFile) {
            return null;
        }

        return $file->store('billing-attachments', 'local');
    }
}
