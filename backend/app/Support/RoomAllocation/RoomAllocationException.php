<?php

namespace App\Support\RoomAllocation;

use RuntimeException;

final class RoomAllocationException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }
}
