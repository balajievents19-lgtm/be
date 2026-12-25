<?php

namespace App\Enums;

enum PaymentKind: string
{
    case Payment = 'payment';
    case Reversal = 'reversal';
}
