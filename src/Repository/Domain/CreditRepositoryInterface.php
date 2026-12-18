<?php

declare(strict_types=1);

namespace App\Repository\Domain;

use App\Entity\Credit;
use App\Enum\CreditStatus;
use App\Enum\PaymentMethod;
use App\Exception\Domain\CreditNotFoundException;
use App\Exception\Domain\DuplicateCreditException;
use Exception;

interface CreditRepositoryInterface
{
    /**
     * @throws CreditNotFoundException
     * @throws DuplicateCreditException
     */
    public function findByClientIdAndActiveStatus(int $clientId): Credit;

    /**
     * @throws DuplicateCreditException
     */
    public function create(
        int $clientId,
        CreditStatus $status,
        int $amount,
        int $duration,
        PaymentMethod $paymentMethod,
    ): Credit;

    /**
     * @throws CreditNotFoundException
     * @throws Exception
     */
    public function changeCreditState(int $id, CreditStatus $status): Credit;
}
