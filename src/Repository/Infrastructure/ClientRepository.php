<?php

declare(strict_types=1);

namespace App\Repository\Infrastructure;

use App\Entity\Client;
use App\Repository\Domain\ClientRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Client>
 */
class ClientRepository extends ServiceEntityRepository implements ClientRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Client::class);
    }

    public function findById(int $id): ?Client
    {
        return $this->find($id);
    }

    private function save(?Client $client = null): void
    {
        if (null !== $client) {
            $this->getEntityManager()->persist($client);
        }
        $this->getEntityManager()->flush();
    }

    public function create(string $firstName, string $lastName, ?string $patronymic): Client
    {
        $client = new Client($firstName, $lastName, $patronymic);
        $this->save($client);

        return $client;
    }
}
