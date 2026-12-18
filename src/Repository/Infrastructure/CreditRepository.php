<?php

declare(strict_types=1);

namespace App\Repository\Infrastructure;

use App\Entity\Credit;
use App\Enum\CreditStatus;
use App\Enum\PaymentMethod;
use App\Exception\Domain\CreditNotFoundException;
use App\Exception\Domain\DuplicateCreditException;
use App\Repository\Domain\CreditRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Doctrine\Persistence\ManagerRegistry;
use Exception;

/** @extends ServiceEntityRepository<Credit> */
class CreditRepository extends ServiceEntityRepository implements CreditRepositoryInterface
{
    public function __construct(public ManagerRegistry $registry)
    {
        parent::__construct($registry, Credit::class);
    }

    /**
     * @throws CreditNotFoundException
     * @throws DuplicateCreditException
     * @throws CreditNotFoundException
     */
    public function findByClientIdAndActiveStatus(int $clientId): Credit
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb->select('l')
            ->from(Credit::class, 'l')
            ->where('l.clientId = :clientid')
            ->andWhere('l.status IN (:statuses)')
            ->setParameter('clientid', $clientId)
            ->setParameter('statuses', CreditStatus::getActive());

        try {
            $credit = $qb->getQuery()->getSingleResult();
            if (!$credit instanceof Credit) {
                throw new NoResultException();
            }

            return $credit;
        } catch (NoResultException) {
            throw new CreditNotFoundException();
        } catch (NonUniqueResultException) {
            throw new DuplicateCreditException();
        }
    }

    /**
     * @throws DuplicateCreditException
     */
    public function create(
        int $clientId,
        CreditStatus $status,
        int $amount,
        int $duration,
        PaymentMethod $paymentMethod,
    ): Credit {
        $credit = new Credit(
            clientId: $clientId,
            status: $status,
            duration: $duration,
            amount: $amount,
            paymentMethod: $paymentMethod,
        );

        try {
            $this->save($credit);
        } catch (UniqueConstraintViolationException) {
            throw new DuplicateCreditException();
        }

        return $credit;
    }

    /**
     * @throws CreditNotFoundException
     * @throws Exception
     */
    public function changeCreditState(int $id, CreditStatus $status): Credit
    {
        $entity = $this->getEntityManager()->find(Credit::class, ['id' => $id]);
        if (null === $entity) {
            throw new CreditNotFoundException();
        }

        $entity->changeState($status);
        $this->save();

        return $entity;
    }

    /**
     * @throws UniqueConstraintViolationException
     */
    private function save(?Credit $credit = null): void
    {
        if (null !== $credit) {
            $this->getEntityManager()->persist($credit);
        }
        $this->getEntityManager()->flush();
    }
}
