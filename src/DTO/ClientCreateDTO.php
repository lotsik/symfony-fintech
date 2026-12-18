<?php

declare(strict_types=1);

namespace App\DTO;

use Symfony\Component\Validator\Constraints as Assert;

final readonly class ClientCreateDTO
{
    public function __construct(
        #[Assert\NotBlank(normalizer: 'trim')]
        public string $firstName,
        #[Assert\NotBlank(normalizer: 'trim')]
        public string $lastName,
        public ?string $patronymic = null,
    ) {
    }
}
