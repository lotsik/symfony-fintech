<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Repository\Domain\ClientRepositoryInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ClientControllerTest extends WebTestCase
{
    #[Test]
    public function getClientRequiresAuthentication(): void
    {
        $http = self::createClient();

        $http->request('GET', '/client');

        self::assertSame(401, $http->getResponse()->getStatusCode());
    }

    #[Test]
    public function getClientRejectsWrongPassword(): void
    {
        $http = self::createClient([], ['PHP_AUTH_USER' => 1, 'PHP_AUTH_PW' => 'wrong']);

        $http->request('GET', '/client');

        self::assertSame(401, $http->getResponse()->getStatusCode());
    }

    #[Test]
    #[DataProvider('fixtureClientsProvider')]
    public function getClientReturnsOwnProfile(int $clientId, string $firstName, string $lastName, ?string $patronymic): void
    {
        $http = self::createClient([], ['PHP_AUTH_USER' => $clientId, 'PHP_AUTH_PW' => '111']);

        $http->request('GET', '/client');

        self::assertSame(200, $http->getResponse()->getStatusCode());
        self::assertSame(
            ['id' => $clientId, 'firstName' => $firstName, 'lastName' => $lastName, 'patronymic' => $patronymic],
            $this->decodeBody($http),
        );
    }

    public static function fixtureClientsProvider(): iterable
    {
        yield 'client with patronymic' => [1, 'Alexander', 'Ivanov', 'Sergeevich'];
        yield 'client without patronymic' => [2, 'Maria', 'Petrova', null];
    }

    #[Test]
    public function createClientStoresAllNameParts(): void
    {
        $http = self::createClient();

        $this->postJson($http, ['firstName' => 'Ivan', 'lastName' => 'Smirnov', 'patronymic' => 'Andreevich']);

        self::assertSame(201, $http->getResponse()->getStatusCode());
        $body = $this->decodeBody($http);
        self::assertSame('Ivan', $body['firstName']);
        self::assertSame('Smirnov', $body['lastName']);
        self::assertSame('Andreevich', $body['patronymic']);
        self::assertIsInt($body['id']);

        $stored = self::getContainer()->get(ClientRepositoryInterface::class)->findById($body['id']);
        self::assertNotNull($stored);
        self::assertSame('Ivan', $stored->getFirstName());
        self::assertSame('Smirnov', $stored->getLastName());
        self::assertSame('Andreevich', $stored->getPatronymic());
    }

    #[Test]
    public function createClientWithoutPatronymicLeavesItNull(): void
    {
        $http = self::createClient();

        $this->postJson($http, ['firstName' => 'Ivan', 'lastName' => 'Smirnov']);

        self::assertSame(201, $http->getResponse()->getStatusCode());
        $body = $this->decodeBody($http);
        self::assertNull($body['patronymic']);

        $stored = self::getContainer()->get(ClientRepositoryInterface::class)->findById($body['id']);
        self::assertNotNull($stored);
        self::assertNull($stored->getPatronymic());
    }

    #[Test]
    public function createdClientGetsNewId(): void
    {
        $http = self::createClient();

        $this->postJson($http, ['firstName' => 'Ivan', 'lastName' => 'Smirnov']);
        $first = $this->decodeBody($http);
        $this->postJson($http, ['firstName' => 'Olga', 'lastName' => 'Kuznetsova']);
        $second = $this->decodeBody($http);

        self::assertGreaterThan(2, $first['id']);
        self::assertGreaterThan($first['id'], $second['id']);
    }

    #[Test]
    #[DataProvider('invalidClientProvider')]
    public function createClientRejectsBlankNames(array $payload): void
    {
        $http = self::createClient();

        $this->postJson($http, $payload);

        self::assertSame(400, $http->getResponse()->getStatusCode());
        self::assertArrayHasKey('error', $this->decodeBody($http));
    }

    public static function invalidClientProvider(): iterable
    {
        yield 'blank first name' => [['firstName' => '', 'lastName' => 'Smirnov']];
        yield 'blank last name' => [['firstName' => 'Ivan', 'lastName' => '']];
        yield 'both names blank' => [['firstName' => '', 'lastName' => '', 'patronymic' => 'Andreevich']];
        yield 'whitespace first name' => [['firstName' => '   ', 'lastName' => 'Smirnov']];
        yield 'whitespace last name' => [['firstName' => 'Ivan', 'lastName' => '  ']];
    }

    #[Test]
    #[DataProvider('malformedClientPayloadProvider')]
    public function createClientRejectsMalformedPayload(string $payload): void
    {
        $http = self::createClient();
        $http->request(
            'POST',
            '/client/create',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: $payload,
        );

        self::assertSame(400, $http->getResponse()->getStatusCode());
    }

    public static function malformedClientPayloadProvider(): iterable
    {
        yield 'broken JSON' => ['{"firstName":"Ivan"'];
        yield 'empty object' => ['{}'];
        yield 'numeric first name' => ['{"firstName":5,"lastName":"Smirnov"}'];
    }

    private function postJson(KernelBrowser $http, array $payload): void
    {
        $http->request(
            'POST',
            '/client/create',
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    private function decodeBody(KernelBrowser $http): array
    {
        return json_decode((string) $http->getResponse()->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
