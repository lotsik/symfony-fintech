<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enum\CreditStatus;
use App\Enum\PaymentMethod;

final readonly class CreditDTO
{
    public function __construct(
        public int $id,
        public int $clientId,
        public CreditStatus $status,
        public int $duration,
        public int $amount,
        public PaymentMethod $paymentMethod,
    ) {
    }
}
