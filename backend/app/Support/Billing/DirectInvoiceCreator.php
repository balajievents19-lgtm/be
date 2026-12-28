<?php

namespace App\Support\Billing;

use App\Enums\EstimateRateBasis;
use App\Enums\InvoiceDocumentStatus;
use App\Enums\InvoicePaymentStatus;
use App\Models\Invoice;
use App\Models\User;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Estimates\EstimateCompanySnapshot;
use App\Support\Estimates\EstimateMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DirectInvoiceCreator
{
    public function __construct(
        private readonly BillingNumberGenerator $numbers,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $user = null): Invoice
    {
        $lines = array_values($data['lines'] ?? []);
        if ($lines === []) {
            throw ValidationException::withMessages([
                'lines' => 'Add at least one bill item.',
            ]);
        }

        return DB::transaction(function () use ($data, $lines, $user): Invoice {
            $subtotal = '0.00';
            $prepared = [];

            foreach ($lines as $index => $line) {
                $name = trim((string) ($line['name'] ?? ''));
                if ($name === '') {
                    throw ValidationException::withMessages([
                        'lines' => 'Each bill item needs a name.',
                    ]);
                }

                $qty = EstimateMoney::of((string) ($line['qty'] ?? '1'));
                $rate = EstimateMoney::of((string) ($line['rate'] ?? '0'));
                $amount = EstimateMoney::mul($qty, $rate);
                $subtotal = EstimateMoney::add($subtotal, $amount);
                $prepared[] = [
                    'sort_order' => $index,
                    'name' => $name,
                    'description' => $line['description'] ?? null,
                    'qty' => $qty,
                    'rate' => $rate,
                    'days' => '1.00',
                    'rate_basis' => EstimateRateBasis::OneTime,
                    'amount' => $amount,
                ];
            }

            $discount = EstimateMoney::of((string) ($data['discount_amount'] ?? '0'));
            $charges = EstimateMoney::of((string) ($data['additional_charges'] ?? '0'));
            $taxRate = EstimateMoney::of((string) ($data['tax_rate'] ?? '0'));
            $taxable = EstimateMoney::add(EstimateMoney::sub($subtotal, $discount), $charges);
            if (EstimateMoney::compare($taxable, '0') < 0) {
                $taxable = '0.00';
            }
            $taxAmount = EstimateMoney::div(EstimateMoney::mul($taxable, $taxRate), '100');
            $grandTotal = EstimateMoney::add($taxable, $taxAmount);
            $snapshot = EstimateCompanySnapshot::fromSettings();

            $invoice = Invoice::query()->create(array_merge($snapshot, [
                'number' => $this->numbers->nextInvoice(),
                'source_estimate_id' => null,
                'source_estimate_number' => null,
                'document_status' => InvoiceDocumentStatus::Issued,
                'payment_status' => InvoicePaymentStatus::Unpaid,
                'invoice_date' => $data['invoice_date'] ?? AnalyticsClock::today(),
                'customer_id' => $data['customer_id'] ?? null,
                'customer_name' => trim((string) $data['customer_name']),
                'customer_mobile' => trim((string) $data['customer_mobile']),
                'customer_address' => $data['customer_address'] ?? null,
                'event_name' => $data['event_name'] ?? null,
                'event_dates' => $data['event_dates'] ?? null,
                'venue' => $data['venue'] ?? null,
                'city' => $data['city'] ?? null,
                'payment_terms' => $data['payment_terms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'discount_amount' => $discount,
                'additional_charges' => $charges,
                'tax_rate' => $taxRate,
                'tax_label' => $data['tax_label'] ?? null,
                'tax_amount' => $taxAmount,
                'subtotal' => $subtotal,
                'grand_total' => $grandTotal,
                'settled_amount' => '0.00',
                'pending_cheque_amount' => '0.00',
                'remaining_balance' => $grandTotal,
                'currency' => 'INR',
                'created_by' => $user?->id,
                'updated_by' => $user?->id,
            ]));

            foreach ($prepared as $line) {
                $invoice->lines()->create($line);
            }

            BillingAuditor::log('invoice_created', $user, $invoice, changes: [
                'invoice_number' => $invoice->number,
                'direct' => true,
                'grand_total' => (string) $invoice->grand_total,
            ]);

            return $invoice->fresh(['lines']) ?? $invoice;
        });
    }
}
