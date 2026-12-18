<?php

declare(strict_types=1);

namespace App\Gateway\Domain;

use App\Exception\Domain\CreditOtpNotFoundException;
use App\Exception\Domain\CreditOtpSendException;

interface CreditOtpSenderInterface
{
    /**
     * @return int OtpId
     *
     * @throws CreditOtpSendException
     */
    public function send(int $creditId): int;

    /**
     * @return int OtpId
     *
     * @throws CreditOtpNotFoundException
     */
    public function getOtpId(int $creditId): int;
}
