<?php

declare(strict_types=1);

namespace App\Enum;

enum PaymentMethod: string
{
    case CARD = 'card';
    case SBP = 'sbp';
    case DIGITAL_RUBLE = 'digital_ruble';
    case CASH = 'cash';
}
