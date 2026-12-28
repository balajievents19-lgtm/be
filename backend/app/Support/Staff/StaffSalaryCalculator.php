<?php

namespace App\Support\Staff;

use App\Enums\StaffAttendanceStatus;
use App\Enums\StaffWageType;
use App\Models\StaffMember;
use App\Models\StaffSalaryPayment;
use App\Support\Estimates\EstimateMoney;
use Carbon\CarbonImmutable;

final class StaffSalaryCalculator
{
    /**
     * @return array{days: string, due: string, paid: string, balance: string}
     */
    public function forPeriod(StaffMember $staff, string $from, string $to): array
    {
        $days = '0.00';
        $attendances = $staff->attendances()
            ->whereDate('work_date', '>=', $from)
            ->whereDate('work_date', '<=', $to)
            ->get();

        foreach ($attendances as $attendance) {
            $status = $attendance->status instanceof StaffAttendanceStatus
                ? $attendance->status
                : StaffAttendanceStatus::from((string) $attendance->status);
            $days = EstimateMoney::add($days, $status->days());
        }

        $due = $staff->wage_type === StaffWageType::Monthly
            ? EstimateMoney::of((string) $staff->wage_amount)
            : EstimateMoney::mul($days, (string) $staff->wage_amount);

        $paid = '0.00';
        $payments = StaffSalaryPayment::query()
            ->where('staff_member_id', $staff->id)
            ->whereDate('period_start', '>=', $from)
            ->whereDate('period_end', '<=', $to)
            ->get();

        foreach ($payments as $payment) {
            $paid = EstimateMoney::add($paid, (string) $payment->amount);
        }

        $balance = EstimateMoney::sub($due, $paid);
        if (EstimateMoney::compare($balance, '0') < 0) {
            $balance = '0.00';
        }

        return [
            'days' => $days,
            'due' => $due,
            'paid' => $paid,
            'balance' => $balance,
        ];
    }

    /**
     * @return array{0: string, 1: string}
     */
    public function monthBounds(?string $month = null): array
    {
        $start = CarbonImmutable::parse(($month ?: now('Asia/Kolkata')->format('Y-m')).'-01', 'Asia/Kolkata')->startOfMonth();

        return [$start->toDateString(), $start->endOfMonth()->toDateString()];
    }
}
