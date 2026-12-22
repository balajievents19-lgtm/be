<?php

namespace App\Support\RoomAllocation;

use App\Models\RoomAllocationNumberSequence;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class RoomAllocationNumberGenerator
{
    public function next(?int $year = null): string
    {
        $year ??= (int) now()->format('Y');
        $attempts = 0;

        while ($attempts < 5) {
            $attempts++;

            try {
                return DB::transaction(function () use ($year): string {
                    $sequence = RoomAllocationNumberSequence::query()
                        ->where('year', $year)
                        ->lockForUpdate()
                        ->first();

                    if ($sequence === null) {
                        RoomAllocationNumberSequence::query()->create([
                            'year' => $year,
                            'last_number' => 0,
                        ]);
                        $sequence = RoomAllocationNumberSequence::query()
                            ->where('year', $year)
                            ->lockForUpdate()
                            ->first();
                    }

                    if ($sequence === null) {
                        throw new RuntimeException('Unable to lock room allocation number sequence.');
                    }

                    $sequence->last_number++;
                    $sequence->save();

                    return sprintf('RA-%d-%04d', $year, $sequence->last_number);
                });
            } catch (Throwable $exception) {
                if ($attempts >= 5) {
                    throw $exception;
                }

                usleep(25_000);
            }
        }

        throw new RuntimeException('Unable to allocate a room allocation reference.');
    }
}
