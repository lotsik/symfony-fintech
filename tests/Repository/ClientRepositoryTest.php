<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Repository\Domain\ClientRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

class ClientRepositoryTest extends KernelTestCase
{
    private ClientRepositoryInterface $repo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repo = self::getContainer()->get(ClientRepositoryInterface::class);
    }

    #[Test]
    #[DataProvider('clientsByIdProvider')]
    public function findsClientById(int $id, string $expectedFirstName, string $expectedLastName, ?string $expectedPatronymic): void
    {
        $client = $this->repo->findById($id);

        self::assertNotNull($client);
        self::assertSame($id, $client->getId());
        self::assertSame($expectedFirstName, $client->getFirstName());
        self::assertSame($expectedLastName, $client->getLastName());
        self::assertSame($expectedPatronymic, $client->getPatronymic());
    }

    public static function clientsByIdProvider(): iterable
    {
        yield [1, 'Alexander', 'Ivanov', 'Sergeevich'];
        yield [2, 'Maria', 'Petrova', null];
    }

    #[Test]
    public function returnsNullForUnknownClient(): void
    {
        self::assertNull($this->repo->findById(-1));
    }
}
