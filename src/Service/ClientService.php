<?php

declare(strict_types=1);

namespace App\Service;

use App\DTO\ClientCreateDTO;
use App\DTO\ClientDTO;
use App\Entity\Client;
use App\Repository\Domain\ClientRepositoryInterface;

class ClientService
{
    public function __construct(
        private readonly ClientRepositoryInterface $clientRepository,
    ) {
    }

    public function findById(int $id): ?ClientDTO
    {
        $client = $this->clientRepository->findById($id);

        return null === $client ? null : $this->toDTO($client);
    }

    public function create(ClientCreateDTO $clientCreateDTO): ClientDTO
    {
        $client = $this->clientRepository->create(
            $clientCreateDTO->firstName,
            $clientCreateDTO->lastName,
            $clientCreateDTO->patronymic,
        );

        return $this->toDTO($client);
    }

    private function toDTO(Client $client): ClientDTO
    {
        return new ClientDTO(
            $client->getId(),
            $client->getFirstName(),
            $client->getLastName(),
            $client->getPatronymic(),
        );
    }
}
