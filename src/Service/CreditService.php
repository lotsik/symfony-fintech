<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\CreditCreateDTO;
use App\DTO\CreditDTO;
use App\Entity\Credit;
use App\Enum\CreditStatus;
use App\Exception\Domain\ClientNotFoundException;
use App\Exception\Domain\CreditNotFoundException;
use App\Exception\Domain\CreditOtpNotFoundException;
use App\Exception\Domain\CreditOtpSendException;
use App\Exception\Domain\DuplicateCreditException;
use App\Gateway\Domain\CreditOtpSenderInterface;
use App\Repository\Domain\ClientRepositoryInterface;
use App\Repository\Domain\CreditRepositoryInterface;
use Exception;

final readonly class CreditService
{
    public function __construct(
        private CreditRepositoryInterface $repository,
        private ClientRepositoryInterface $clientRepository,
        private CreditOtpSenderInterface $creditOtpSender,
    ) {
    }

    /**
     * @throws DuplicateCreditException
     * @throws ClientNotFoundException
     * @throws Exception
     */
    public function createAndRequestOtp(CreditCreateDTO $input, int $clientId): CreditDTO
    {
        $this->isClientExists($clientId);

        $credit = $this->repository->create(
            $clientId,
            CreditStatus::CREATED,
            $input->amount,
            $input->duration,
            $input->paymentMethod,
        );

        return $this->requestOtp($credit);
    }

    /**
     * @throws ClientNotFoundException
     * @throws CreditNotFoundException
     * @throws DuplicateCreditException
     * @throws Exception
     */
    public function changeCreditState(int $clientId): CreditDTO
    {
        $this->isClientExists($clientId);
        $credit = $this->repository->findByClientIdAndActiveStatus($clientId);

        return $this->requestOtp($credit);
    }

    /**
     * @throws CreditNotFoundException
     * @throws Exception
     */
    public function requestOtp(Credit $credit): CreditDTO
    {
        if (!$credit->getStatus()->isAllowedChangeTo(CreditStatus::PENDING)) {
            return $this->toDTO($credit);
        }

        try {
            $this->creditOtpSender->getOtpId($credit->getId());
        } catch (CreditOtpNotFoundException) {
            try {
                $this->creditOtpSender->send($credit->getId());
            } catch (CreditOtpSendException) {
                return $this->toDTO($credit);
            }
        }

        $credit = $this->repository->changeCreditState($credit->getId(), CreditStatus::PENDING);

        return $this->toDTO($credit);
    }

    /**
     * @throws DuplicateCreditException
     * @throws ClientNotFoundException
     * @throws CreditNotFoundException
     */
    public function findByClientId(int $clientId): CreditDTO
    {
        $this->isClientExists($clientId);
        $credit = $this->repository->findByClientIdAndActiveStatus($clientId);

        return $this->toDTO($credit);
    }

    /**
     * @throws ClientNotFoundException
     */
    private function isClientExists(int $clientId): void
    {
        if (null === $this->clientRepository->findById($clientId)) {
            throw new ClientNotFoundException();
        }
    }

    private function toDTO(Credit $credit): CreditDTO
    {
        return new CreditDTO(
            $credit->getId(),
            $credit->getClientId(),
            $credit->getStatus(),
            $credit->getDuration(),
            $credit->getAmount(),
            $credit->getPaymentMethod(),
        );
    }
}
