<?php

namespace App\Support\Billing;

use App\Enums\PayableBillStatus;
use App\Models\PayableBill;
use App\Models\PayablePayment;
use App\Models\User;
use App\Support\Analytics\AnalyticsClock;
use App\Support\Estimates\EstimateMoney;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class PayableBillService
{
    public function __construct(
        private readonly BillingNumberGenerator $numbers,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, ?User $user = null): PayableBill
    {
        $amount = EstimateMoney::of((string) ($data['amount'] ?? '0'));
        if (EstimateMoney::compare($amount, '0') <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'Bill amount must be greater than zero.',
            ]);
        }

        return PayableBill::query()->create([
            'number' => $this->numbers->nextPayable(),
            'vendor_id' => $data['vendor_id'],
            'bill_date' => $data['bill_date'] ?? AnalyticsClock::today(),
            'vendor_bill_number' => $data['vendor_bill_number'] ?? null,
            'description' => $data['description'] ?? null,
            'amount' => $amount,
            'paid_amount' => '0.00',
            'balance' => $amount,
            'status' => PayableBillStatus::Unpaid,
            'notes' => $data['notes'] ?? null,
            'created_by' => $user?->id,
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function recordPayment(PayableBill $bill, array $data, ?User $user = null): PayablePayment
    {
        return DB::transaction(function () use ($bill, $data, $user): PayablePayment {
            $locked = PayableBill::query()->whereKey($bill->id)->lockForUpdate()->firstOrFail();
            $amount = EstimateMoney::of((string) ($data['amount'] ?? '0'));

            if (EstimateMoney::compare($amount, '0') <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            if (EstimateMoney::compare($amount, (string) $locked->balance) > 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment cannot be more than the remaining balance.',
                ]);
            }

            $payment = $locked->payments()->create([
                'amount' => $amount,
                'method' => $data['method'],
                'payment_date' => $data['payment_date'] ?? AnalyticsClock::today(),
                'reference' => $data['reference'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => $user?->id,
            ]);

            $paid = EstimateMoney::add((string) $locked->paid_amount, $amount);
            $balance = EstimateMoney::sub((string) $locked->amount, $paid);
            $status = EstimateMoney::compare($balance, '0') === 0
                ? PayableBillStatus::Paid
                : PayableBillStatus::PartiallyPaid;

            $locked->update([
                'paid_amount' => $paid,
                'balance' => $balance,
                'status' => $status,
            ]);

            return $payment;
        });
    }
}
