<?php

declare(strict_types=1);

namespace App\Gateway\Infrastructure;

use App\Exception\Domain\CreditOtpNotFoundException;
use App\Gateway\Domain\CreditOtpSenderInterface;
use Psr\Log\LoggerInterface;

final class CreditOtpSenderStub implements CreditOtpSenderInterface
{
    /** @var array<int, true> */
    private array $sent = [];

    public function __construct(
        private LoggerInterface $logger,
    ) {
    }

    public function send(int $creditId): int
    {
        $this->sent[$creditId] = true;
        $this->logger->info('OTP sent', ['creditId' => $creditId]);

        return $creditId;
    }

    public function getOtpId(int $creditId): int
    {
        if (!isset($this->sent[$creditId])) {
            throw new CreditOtpNotFoundException();
        }

        return $creditId;
    }
}
