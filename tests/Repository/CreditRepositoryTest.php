<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\Credit;
use App\Enum\CreditStatus;
use App\Enum\PaymentMethod;
use App\Exception\Domain\CreditNotFoundException;
use App\Exception\Domain\DuplicateCreditException;
use App\Repository\Domain\CreditRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class CreditRepositoryTest extends KernelTestCase
{
    private CreditRepositoryInterface $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = self::getContainer()->get(CreditRepositoryInterface::class);
    }

    #[Test]
    public function createsCreditWithGivenState(): void
    {
        $credit = $this->repo->create(1, CreditStatus::CREATED, 10000, 30, PaymentMethod::CARD);

        self::assertGreaterThan(0, $credit->getId());
        self::assertSame(1, $credit->getClientId());
        self::assertSame(CreditStatus::CREATED, $credit->getStatus());
        self::assertSame(10000, $credit->getAmount());
        self::assertSame(30, $credit->getDuration());
        self::assertSame(PaymentMethod::CARD, $credit->getPaymentMethod());
    }

    #[Test]
    public function findsActiveCreditByClientId(): void
    {
        $created = $this->createCredit(1);

        $found = $this->repo->findByClientIdAndActiveStatus(1);

        self::assertSame($created->getId(), $found->getId());
    }

    #[Test]
    public function findsOnlyOwnActiveCredit(): void
    {
        $first = $this->createCredit(1);
        $second = $this->createCredit(2);

        self::assertSame($first->getId(), $this->repo->findByClientIdAndActiveStatus(1)->getId());
        self::assertSame($second->getId(), $this->repo->findByClientIdAndActiveStatus(2)->getId());
    }

    #[Test]
    public function throwsNotFoundWhenClientHasNoCredit(): void
    {
        $this->expectException(CreditNotFoundException::class);

        $this->repo->findByClientIdAndActiveStatus(1);
    }

    #[Test]
    public function throwsNotFoundWhenOnlyCompletedCreditExists(): void
    {
        $this->createCredit(1, CreditStatus::COMPLETED);

        $this->expectException(CreditNotFoundException::class);

        $this->repo->findByClientIdAndActiveStatus(1);
    }

    #[Test]
    #[DataProvider('activeStatusesProvider')]
    public function rejectsSecondActiveCreditForSameClient(CreditStatus $activeStatus): void
    {
        $this->createCredit(1, $activeStatus);

        $this->expectException(DuplicateCreditException::class);

        $this->createCredit(1);
    }

    public static function activeStatusesProvider(): iterable
    {
        yield 'created' => [CreditStatus::CREATED];
        yield 'pending' => [CreditStatus::PENDING];
    }

    #[Test]
    public function allowsNewCreditAfterPreviousCompleted(): void
    {
        $this->createCredit(1, CreditStatus::COMPLETED);

        $new = $this->createCredit(1);

        self::assertSame($new->getId(), $this->repo->findByClientIdAndActiveStatus(1)->getId());
    }

    #[Test]
    public function changesCreditState(): void
    {
        $credit = $this->createCredit(1);

        $changed = $this->repo->changeCreditState($credit->getId(), CreditStatus::PENDING);

        self::assertNotNull($changed);
        self::assertSame(CreditStatus::PENDING, $changed->getStatus());
        self::assertSame(CreditStatus::PENDING, $this->repo->findByClientIdAndActiveStatus(1)->getStatus());
    }

    #[Test]
    public function completedCreditStopsBeingActive(): void
    {
        $credit = $this->createCredit(1);

        $this->repo->changeCreditState($credit->getId(), CreditStatus::COMPLETED);

        $this->expectException(CreditNotFoundException::class);

        $this->repo->findByClientIdAndActiveStatus(1);
    }

    #[Test]
    public function throwsNotFoundWhenChangingUnknownCredit(): void
    {
        $this->expectException(CreditNotFoundException::class);

        $this->repo->changeCreditState(-1, CreditStatus::PENDING);
    }

    private function createCredit(int $clientId, CreditStatus $status = CreditStatus::CREATED): Credit
    {
        return $this->repo->create($clientId, $status, 10000, 30, PaymentMethod::CARD);
    }
}
