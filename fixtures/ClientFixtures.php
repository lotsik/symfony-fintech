<?php

declare(strict_types=1);

namespace App\Fixtures;

use App\Entity\Client;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

final class ClientFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $manager->getConnection()->executeStatement("DELETE FROM sqlite_sequence WHERE name = 'clients'");

        $client1 = new Client('Alexander', 'Ivanov', 'Sergeevich');
        $client2 = new Client('Maria', 'Petrova');
        $manager->persist($client1);
        $manager->persist($client2);
        $manager->flush();
    }
}
