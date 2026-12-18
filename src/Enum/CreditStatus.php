<?php

declare(strict_types=1);

namespace App\Enum;

enum CreditStatus: string
{
    case CREATED = 'created';
    case PENDING = 'pending';
    case COMPLETED = 'completed';

    /**
     * @return CreditStatus[]
     */
    public static function getActive(): array
    {
        return [
            self::CREATED,
            self::PENDING,
        ];
    }

    public function isAllowedChangeTo(CreditStatus $newStatus): bool
    {
        return match (true) {
            $this === CreditStatus::CREATED => in_array(
                $newStatus,
                [CreditStatus::PENDING, CreditStatus::COMPLETED],
                true
            ),
            $this === CreditStatus::PENDING => $newStatus === CreditStatus::COMPLETED,
            default => false,
        };
    }
}
