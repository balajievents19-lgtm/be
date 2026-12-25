<?php

namespace App\Support\Analytics;

use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Analytics and admin reporting clock.
 *
 * Store timestamps in UTC. Interpret calendar days, filters, grouping,
 * display, and exports in Asia/Kolkata (IST, UTC+05:30, no DST).
 */
final class AnalyticsClock
{
    public const TIMEZONE = 'Asia/Kolkata';

    public const OFFSET_MINUTES = 330;

    public static function now(): Carbon
    {
        return now(self::TIMEZONE);
    }

    public static function today(): string
    {
        return self::now()->toDateString();
    }

    public static function year(): int
    {
        return (int) self::now()->format('Y');
    }

    public static function todayStartUtc(): Carbon
    {
        return self::now()->copy()->startOfDay()->utc();
    }

    public static function todayEndUtc(): Carbon
    {
        return self::now()->copy()->endOfDay()->utc();
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function utcRange(?string $from, ?string $to, int $defaultDays = 29): array
    {
        $endIst = filled($to)
            ? Carbon::parse($to, self::TIMEZONE)->endOfDay()
            : self::now()->copy()->endOfDay();
        $startIst = filled($from)
            ? Carbon::parse($from, self::TIMEZONE)->startOfDay()
            : $endIst->copy()->subDays($defaultDays)->startOfDay();

        if ($startIst->gt($endIst)) {
            [$startIst, $endIst] = [$endIst->copy()->startOfDay(), $startIst->copy()->endOfDay()];
        }

        return [$startIst->copy()->utc(), $endIst->copy()->utc()];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function utcDayRange(string $istDate): array
    {
        $start = Carbon::parse($istDate, self::TIMEZONE)->startOfDay();

        return [$start->copy()->utc(), $start->copy()->endOfDay()->utc()];
    }

    public static function startOfIstMonthUtc(): Carbon
    {
        return self::now()->copy()->startOfMonth()->utc();
    }

    public static function endOfIstMonthUtc(): Carbon
    {
        return self::now()->copy()->endOfMonth()->utc();
    }

    public static function istDate(CarbonInterface $value): string
    {
        return $value->copy()->timezone(self::TIMEZONE)->toDateString();
    }

    public static function format(?CarbonInterface $value, string $pattern = 'd M Y H:i'): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value->copy()->timezone(self::TIMEZONE)->format($pattern).' IST';
    }

    public static function csvDateTime(?CarbonInterface $value): string
    {
        if ($value === null) {
            return '';
        }

        return $value->copy()->timezone(self::TIMEZONE)->format('Y-m-d H:i');
    }

    public static function toIsoIst(?CarbonInterface $value): ?string
    {
        if ($value === null) {
            return null;
        }

        return $value->copy()->timezone(self::TIMEZONE)->toIso8601String();
    }

    public static function sqlShifted(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "datetime({$column}, '+".self::OFFSET_MINUTES." minutes')"
            : 'DATE_ADD('.$column.', INTERVAL '.self::OFFSET_MINUTES.' MINUTE)';
    }

    public static function dateExpression(string $column): string
    {
        $shifted = self::sqlShifted($column);

        return DB::connection()->getDriverName() === 'sqlite'
            ? "date({$shifted})"
            : "DATE({$shifted})";
    }

    public static function hourExpression(string $column): string
    {
        $shifted = self::sqlShifted($column);

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%d %H:00', {$shifted})"
            : "DATE_FORMAT({$shifted}, '%Y-%m-%d %H:00')";
    }

    public static function weekExpression(string $column): string
    {
        $shifted = self::sqlShifted($column);

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%W', {$shifted})"
            : "DATE_FORMAT({$shifted}, '%x-%v')";
    }

    public static function monthExpression(string $column): string
    {
        $shifted = self::sqlShifted($column);

        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$shifted})"
            : "DATE_FORMAT({$shifted}, '%Y-%m')";
    }
}
