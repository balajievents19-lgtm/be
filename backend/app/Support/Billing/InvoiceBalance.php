<?php

namespace App\Support\Billing;

use App\Enums\InvoicePaymentStatus;
use App\Enums\PaymentKind;
use App\Enums\PaymentRecordStatus;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Support\Estimates\EstimateMoney;

final class InvoiceBalance
{
    /**
     * @return array{
     *     settled_amount: string,
     *     pending_cheque_amount: string,
     *     remaining_balance: string,
     *     unallocated_balance: string,
     *     payment_status: InvoicePaymentStatus
     * }
     */
    public static function calculate(Invoice $invoice): array
    {
        $invoice->loadMissing('payments');

        $settled = '0.00';
        $pending = '0.00';

        foreach ($invoice->payments as $payment) {
            $amount = EstimateMoney::of((string) $payment->amount);

            if ($payment->kind === PaymentKind::Reversal) {
                continue;
            }

            if ($payment->status === PaymentRecordStatus::PendingClearance) {
                $pending = EstimateMoney::add($pending, $amount);
                continue;
            }

            if ($payment->status?->countsAsSettled()) {
                $settled = EstimateMoney::add($settled, $amount);
            }
        }

        if (EstimateMoney::compare($settled, '0') < 0) {
            $settled = '0.00';
        }

        $total = EstimateMoney::of((string) $invoice->grand_total);
        $remaining = EstimateMoney::sub($total, $settled);
        if (EstimateMoney::compare($remaining, '0') < 0) {
            $remaining = '0.00';
        }

        $unallocated = EstimateMoney::sub($remaining, $pending);
        if (EstimateMoney::compare($unallocated, '0') < 0) {
            $unallocated = '0.00';
        }

        $status = InvoicePaymentStatus::Unpaid;
        if (EstimateMoney::compare($settled, '0') > 0 && EstimateMoney::compare($settled, $total) < 0) {
            $status = InvoicePaymentStatus::PartiallyPaid;
        } elseif (EstimateMoney::compare($settled, $total) >= 0 && EstimateMoney::compare($total, '0') > 0) {
            $status = InvoicePaymentStatus::Paid;
        }

        return [
            'settled_amount' => $settled,
            'pending_cheque_amount' => $pending,
            'remaining_balance' => $remaining,
            'unallocated_balance' => $unallocated,
            'payment_status' => $status,
        ];
    }

    public static function refresh(Invoice $invoice): Invoice
    {
        $totals = self::calculate($invoice->fresh(['payments']) ?? $invoice);
        $invoice->settled_amount = $totals['settled_amount'];
        $invoice->pending_cheque_amount = $totals['pending_cheque_amount'];
        $invoice->remaining_balance = $totals['remaining_balance'];
        $invoice->payment_status = $totals['payment_status'];
        $invoice->save();

        return $invoice;
    }

    public static function settledContribution(InvoicePayment $payment): string
    {
        if ($payment->kind === PaymentKind::Reversal) {
            return '0.00';
        }

        if ($payment->status?->countsAsSettled()) {
            return EstimateMoney::of((string) $payment->amount);
        }

        return '0.00';
    }
}
