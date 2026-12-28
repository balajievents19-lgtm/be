<?php

namespace App\Support\Billing;

use App\Models\BillingNumberSequence;
use App\Support\Analytics\AnalyticsClock;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class BillingNumberGenerator
{
    public function nextInvoice(?int $year = null): string
    {
        return $this->next('invoice', $year, 'BRE-INV-%d-%04d');
    }

    public function nextReceipt(?int $year = null): string
    {
        return $this->next('receipt', $year, 'BRE-RCP-%d-%05d');
    }

    public function nextPayable(?int $year = null): string
    {
        return $this->next('payable', $year, 'BRE-PAYB-%d-%04d');
    }

    private function next(string $kind, ?int $year, string $format): string
    {
        $year ??= AnalyticsClock::year();
        $attempts = 0;

        while ($attempts < 5) {
            $attempts++;

            try {
                return DB::transaction(function () use ($kind, $year, $format): string {
                    $sequence = BillingNumberSequence::query()
                        ->where('kind', $kind)
                        ->where('year', $year)
                        ->lockForUpdate()
                        ->first();

                    if ($sequence === null) {
                        BillingNumberSequence::query()->create([
                            'kind' => $kind,
                            'year' => $year,
                            'last_number' => 0,
                        ]);
                        $sequence = BillingNumberSequence::query()
                            ->where('kind', $kind)
                            ->where('year', $year)
                            ->lockForUpdate()
                            ->first();
                    }

                    if ($sequence === null) {
                        throw new RuntimeException('Unable to lock billing number sequence.');
                    }

                    $sequence->last_number++;
                    $sequence->save();

                    return sprintf($format, $year, $sequence->last_number);
                });
            } catch (Throwable $exception) {
                if ($attempts >= 5) {
                    throw $exception;
                }

                usleep(25_000);
            }
        }

        throw new RuntimeException('Unable to allocate a billing number.');
    }
}
