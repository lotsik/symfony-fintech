<?php

declare(strict_types=1);

namespace App\Repository\Domain;

use App\Entity\Client;

interface ClientRepositoryInterface
{
    public function findById(int $id): ?Client;

    public function create(string $firstName, string $lastName, ?string $patronymic): Client;
}
