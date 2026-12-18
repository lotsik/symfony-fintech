<?php

declare(strict_types=1);

namespace App\DTO;

use App\Enum\PaymentMethod;
use Symfony\Component\Validator\Constraints as Assert;

final readonly class CreditCreateDTO
{
    public function __construct(
        #[Assert\Range(min: 5000, max: 50000)]
        public int $amount,
        #[Assert\Range(min: 30, max: 90)]
        public int $duration,
        #[Assert\Choice(callback: [PaymentMethod::class, 'cases'])]
        public PaymentMethod $paymentMethod,
    ) {
    }
}
