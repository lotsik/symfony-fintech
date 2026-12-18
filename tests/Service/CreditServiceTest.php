<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\DTO\CreditCreateDTO;
use App\Enum\PaymentMethod;
use App\Exception\Domain\ClientNotFoundException;
use App\Gateway\Domain\CreditOtpSenderInterface;
use App\Repository\Domain\ClientRepositoryInterface;
use App\Repository\Domain\CreditRepositoryInterface;
use App\Service\CreditService;
use PHPUnit\Framework\TestCase;

final class CreditServiceTest extends TestCase
{
    public function testCreateReportsMissingClient(): void
    {
        $creditRepository = $this->createMock(CreditRepositoryInterface::class);
        $creditRepository->expects(self::never())->method('create');

        $service = $this->createService($creditRepository);

        $this->expectException(ClientNotFoundException::class);

        $service->createAndRequestOtp(new CreditCreateDTO(10000, 30, PaymentMethod::CARD), 999);
    }

    public function testLookupReportsMissingClient(): void
    {
        $creditRepository = $this->createMock(CreditRepositoryInterface::class);
        $creditRepository->expects(self::never())->method('findByClientIdAndActiveStatus');

        $service = $this->createService($creditRepository);

        $this->expectException(ClientNotFoundException::class);

        $service->findByClientId(999);
    }

    public function testOtpRetryReportsMissingClient(): void
    {
        $creditRepository = $this->createMock(CreditRepositoryInterface::class);
        $creditRepository->expects(self::never())->method('findByClientIdAndActiveStatus');

        $service = $this->createService($creditRepository);

        $this->expectException(ClientNotFoundException::class);

        $service->changeCreditState(999);
    }

    private function createService(CreditRepositoryInterface $creditRepository): CreditService
    {
        $clientRepository = $this->createMock(ClientRepositoryInterface::class);
        $clientRepository->expects(self::once())->method('findById')->with(999)->willReturn(null);

        $otpSender = $this->createMock(CreditOtpSenderInterface::class);
        $otpSender->expects(self::never())->method('send');
        $otpSender->expects(self::never())->method('getOtpId');

        return new CreditService($creditRepository, $clientRepository, $otpSender);
    }
}
