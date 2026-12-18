<?php

declare(strict_types=1);

namespace App\Tests\Gateway;

use App\Exception\Domain\CreditOtpNotFoundException;
use App\Exception\Domain\CreditOtpSendException;
use App\Gateway\Domain\CreditOtpSenderInterface;

class CreditOtpSenderMock implements CreditOtpSenderInterface
{
    /** @var list<int> */
    public static array $sends = [];
    /** @var array<int, true> */
    public static array $confirmed = [];
    public static bool $throwOnSend = false;
    public static bool $throwOnGetOtpId = false;

    /**
     * @throws CreditOtpSendException
     */
    public function send(int $creditId): int
    {
        self::$sends[] = $creditId;

        if (self::$throwOnSend) {
            throw new CreditOtpSendException();
        }

        self::$confirmed[$creditId] = true;

        return $creditId;
    }

    /**
     * @throws CreditOtpNotFoundException
     */
    public function getOtpId(int $creditId): int
    {
        if (self::$throwOnGetOtpId || !isset(self::$confirmed[$creditId])) {
            throw new CreditOtpNotFoundException();
        }

        return $creditId;
    }

    public static function reset(): void
    {
        self::$sends = [];
        self::$confirmed = [];
        self::$throwOnSend = false;
        self::$throwOnGetOtpId = false;
    }

    /**
     * @return list<int>
     */
    public static function attemptsFor(int $creditId): array
    {
        return array_values(array_filter(self::$sends, static fn (int $id): bool => $id === $creditId));
    }
}
