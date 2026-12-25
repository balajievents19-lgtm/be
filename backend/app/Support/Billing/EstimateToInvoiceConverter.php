<?php

namespace App\Support\Billing;

use App\Enums\EstimateStatus;
use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Estimates\EstimateAuditor;
use App\Support\Estimates\EstimateMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EstimateToInvoiceConverter
{
    public function __construct(
        private readonly BillingNumberGenerator $numbers,
    ) {}

    public function convert(Estimate $estimate, ?User $user = null): Invoice
    {
        return DB::transaction(function () use ($estimate, $user): Invoice {
            $locked = Estimate::query()->whereKey($estimate->id)->lockForUpdate()->firstOrFail();
            $locked->load(['lines', 'invoice']);

            if ($locked->displayStatus() !== EstimateStatus::Accepted) {
                throw ValidationException::withMessages([
                    'estimate' => 'Only an Accepted estimate can be converted to a bill.',
                ]);
            }

            if ($locked->invoice !== null) {
                throw ValidationException::withMessages([
                    'estimate' => 'This estimate already has a final invoice.',
                ]);
            }

            $invoice = Invoice::query()->create([
                'number' => $this->numbers->nextInvoice(),
                'source_estimate_id' => $locked->id,
                'source_estimate_number' => $locked->number,
                'document_status' => InvoiceDocumentStatus::Issued,
                'payment_status' => InvoicePaymentStatus::Unpaid,
                'invoice_date' => AnalyticsClock::today(),
                'customer_id' => $locked->customer_id,
                'customer_name' => $locked->customer_name,
                'customer_mobile' => $locked->customer_mobile,
                'customer_address' => null,
                'event_type_id' => $locked->event_type_id,
                'event_name' => $locked->event_name,
                'event_dates' => $locked->event_dates,
                'venue' => $locked->venue,
                'city' => $locked->city,
                'payment_terms' => $locked->payment_terms,
                'payment_schedule' => $locked->payment_schedule,
                'notes' => $locked->notes,
                'discount_amount' => $locked->discount_amount,
                'additional_charges' => $locked->additional_charges,
                'tax_rate' => $locked->tax_rate,
                'tax_label' => $locked->tax_label,
                'tax_amount' => $locked->tax_amount,
                'subtotal' => $locked->subtotal,
                'grand_total' => $locked->grand_total,
                'settled_amount' => '0.00',
                'pending_cheque_amount' => '0.00',
                'remaining_balance' => EstimateMoney::of((string) $locked->grand_total),
                'currency' => $locked->currency ?: 'INR',
                'issued_company_name' => $locked->issued_company_name,
                'issued_company_tagline' => $locked->issued_company_tagline,
                'issued_phone' => $locked->issued_phone,
                'issued_email' => $locked->issued_email,
                'issued_address' => $locked->issued_address,
                'issued_website' => $locked->issued_website,
                'issued_logo_path' => $locked->issued_logo_path,
                'created_by' => $user?->id,
                'updated_by' => $user?->id,
            ]);

            foreach ($locked->lines as $line) {
                $invoice->lines()->create([
                    'sort_order' => $line->sort_order,
                    'name' => $line->name,
                    'description' => $line->description,
                    'qty' => $line->qty,
                    'rate' => $line->rate,
                    'days' => $line->days,
                    'rate_basis' => $line->rate_basis,
                    'amount' => $line->amount,
                ]);
            }

            BillingAuditor::log('estimate_converted', $user, $invoice, $locked, changes: [
                'estimate_number' => $locked->number,
                'invoice_number' => $invoice->number,
                'grand_total' => (string) $invoice->grand_total,
            ]);
            BillingAuditor::log('invoice_created', $user, $invoice, $locked, changes: [
                'invoice_number' => $invoice->number,
            ]);
            EstimateAuditor::log($locked, 'converted_to_invoice', $user, [
                'invoice_number' => $invoice->number,
            ]);

            return $invoice->fresh(['lines', 'sourceEstimate']) ?? $invoice;
        });
    }
}
