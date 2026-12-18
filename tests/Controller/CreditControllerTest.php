<?php

declare(strict_types=1);

namespace App\Tests\Controller;

use App\Tests\Gateway\CreditOtpSenderMock;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

class CreditControllerTest extends WebTestCase
{
    private const BASELINE_PAYLOAD = [
        'duration' => 30,
        'amount' => 10000,
        'paymentMethod' => 'card',
    ];

    protected function tearDown(): void
    {
        parent::tearDown();
        CreditOtpSenderMock::reset();
    }

    #[Test]
    public function unauthorizedClientCannotApplyForCredit(): void
    {
        $browser = self::createClient();

        $response = $this->postCredit($browser, self::BASELINE_PAYLOAD, null);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    #[Test]
    public function creditIsPendingWhenOtpSent(): void
    {
        $browser = self::createClient();

        $credit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );

        self::assertSame([$credit['id']], CreditOtpSenderMock::$sends);
    }

    #[Test]
    public function otpIsBoundToCreditIdInsteadOfClientId(): void
    {
        $browser = self::createClient();

        $firstCredit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );
        self::assertSame(
            [$firstCredit['id']],
            CreditOtpSenderMock::$sends,
            'The OTP must be sent by credit ID, not by client ID.',
        );

        self::markCreditCompleted($firstCredit['id']);
        CreditOtpSenderMock::reset();

        $secondCredit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );
        self::assertSame(
            [$secondCredit['id']],
            CreditOtpSenderMock::$sends,
            'A new OTP must use the new credit ID, not the unchanged client ID.',
        );
    }

    #[Test]
    public function creditStaysCreatedWhenOtpFails(): void
    {
        $browser = self::createClient();
        CreditOtpSenderMock::$throwOnSend = true;

        $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'created',
            1,
        );
    }

    #[Test]
    public function repeatedCreditWhilePendingIsConflict(): void
    {
        $browser = self::createClient();

        $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );
        $duplicateResponse = $this->postCredit($browser, self::BASELINE_PAYLOAD);

        self::assertSame(Response::HTTP_CONFLICT, $duplicateResponse->getStatusCode());
    }

    #[Test]
    public function repeatedCreditWhileCreatedIsConflict(): void
    {
        $browser = self::createClient();
        CreditOtpSenderMock::$throwOnSend = true;

        $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'created',
            1,
        );
        $duplicateResponse = $this->postCredit($browser, self::BASELINE_PAYLOAD);

        self::assertSame(Response::HTTP_CONFLICT, $duplicateResponse->getStatusCode());
    }

    #[Test]
    public function otpRecoveryAfterFailure(): void
    {
        $browser = self::createClient();
        CreditOtpSenderMock::$throwOnSend = true;

        // First attempt fails, credit stays created
        $credit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'created',
            1,
        );

        // Second POST would be 409 (unique index), but we use POST /credit/otp to recover
        CreditOtpSenderMock::$throwOnSend = false;

        // Retry OTP sending via dedicated endpoint
        $response = $browser->request('POST', '/credit/otp', server: [
            'PHP_AUTH_USER' => '1',
            'PHP_AUTH_PW' => '111',
        ]);
        self::assertSame(200, $browser->getResponse()->getStatusCode());
        $recovered = $this->decodeCredit($browser->getResponse());
        self::assertSame('pending', $recovered['status']);
        self::assertSame($credit['id'], $recovered['id']);

        // Verify no duplicate send was attempted
        self::assertCount(2, CreditOtpSenderMock::$sends);
    }

    #[Test]
    public function clientsHaveIndependentActiveCredits(): void
    {
        $browser = self::createClient();
        $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );

        $emptyResponse = $this->getCredit($browser, 2, true);
        self::assertSame(Response::HTTP_OK, $emptyResponse->getStatusCode());
        self::assertSame('', $emptyResponse->getContent());

        $secondClientPayload = [
            ...self::BASELINE_PAYLOAD,
            'duration' => 90,
            'amount' => 50000,
            'paymentMethod' => 'digital_ruble',
        ];
        $secondClientCredit = $this->assertCreditMatches(
            $this->postCredit($browser, $secondClientPayload, 2),
            $secondClientPayload,
            'pending',
            2,
        );

        $activeResponse = $this->getCredit($browser, 2, true);
        self::assertSame(Response::HTTP_OK, $activeResponse->getStatusCode());
        self::assertSame($secondClientCredit, self::decodeCredit($activeResponse));
    }

    #[Test]
    public function secondClientRepeatedCreditIsConflict(): void
    {
        $browser = self::createClient();
        $originalCredit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD, 2),
            self::BASELINE_PAYLOAD,
            'pending',
            2,
        );

        $replacementPayload = [
            ...self::BASELINE_PAYLOAD,
            'duration' => 90,
            'amount' => 50000,
            'paymentMethod' => 'sbp',
        ];
        $conflictResponse = $this->postCredit($browser, $replacementPayload, 2);
        self::assertSame(Response::HTTP_CONFLICT, $conflictResponse->getStatusCode());

        $activeResponse = $this->getCredit($browser, 2);
        self::assertSame(Response::HTTP_OK, $activeResponse->getStatusCode());
        $activeCredit = self::decodeCredit($activeResponse);
        self::assertSame($originalCredit, $activeCredit);
        self::assertSame(30, $activeCredit['duration']);
        self::assertSame(10000, $activeCredit['amount']);
        self::assertSame('card', $activeCredit['paymentMethod']);
    }

    #[Test]
    public function unknownPaymentMethodIsRejected(): void
    {
        $browser = self::createClient();

        $response = $this->postCredit($browser, [
            ...self::BASELINE_PAYLOAD,
            'paymentMethod' => 'sbp1',
        ]);

        self::assertSame(Response::HTTP_BAD_REQUEST, $response->getStatusCode());
    }

    #[Test]
    #[DataProvider('creditValidationProvider')]
    public function creditValidation(array $requestData, int $expectedCode): void
    {
        $browser = self::createClient();

        $response = $this->postCredit($browser, $requestData);

        self::assertSame($expectedCode, $response->getStatusCode());
    }

    public static function creditValidationProvider(): iterable
    {
        yield [['duration' => null, 'amount' => null, 'paymentMethod' => null], 400];
        yield [['duration' => 30, 'amount' => null, 'paymentMethod' => null], 400];
        yield [[], 400];
        yield [['duration' => 0, 'amount' => 50, 'paymentMethod' => ''], 400];
        yield [['duration' => 31, 'amount' => 10000, 'paymentMethod' => 'sbp1'], 400];
        yield [['duration' => 100, 'amount' => 10000, 'paymentMethod' => 'sbp'], 400];
        yield [['duration' => 60, 'amount' => 500000, 'paymentMethod' => 'card'], 400];
        yield [['duration' => 30, 'amount' => 10000, 'paymentMethod' => 'sbp'], 201];
        yield [['duration' => 90, 'amount' => 50000, 'paymentMethod' => 'digital_ruble'], 201];
        yield 'minimum duration and amount' => [['duration' => 30, 'amount' => 5000, 'paymentMethod' => 'card'], 201];
        yield 'amount one below the minimum' => [['duration' => 30, 'amount' => 4999, 'paymentMethod' => 'card'], 400];
        yield 'amount one above the maximum' => [['duration' => 30, 'amount' => 50001, 'paymentMethod' => 'card'], 400];
        yield 'duration one below the minimum' => [['duration' => 29, 'amount' => 5000, 'paymentMethod' => 'sbp'], 400];
        yield 'duration one above the maximum' => [['duration' => 91, 'amount' => 50000, 'paymentMethod' => 'digital_ruble'], 400];
        yield 'duration is not a number' => [['duration' => 'abc', 'amount' => 50000, 'paymentMethod' => 'digital_ruble'], 400];
        yield 'amount is not a number' => [['duration' => 45, 'amount' => 'qwe', 'paymentMethod' => 'card'], 400];
    }

    #[Test]
    public function activeCreditUnauthorized(): void
    {
        $browser = self::createClient();

        $response = $this->getCredit($browser, null);

        self::assertSame(Response::HTTP_UNAUTHORIZED, $response->getStatusCode());
    }

    #[Test]
    public function activeCreditIsEmptyWhenAbsent(): void
    {
        $browser = self::createClient();

        $response = $this->getCredit($browser);

        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }

    #[Test]
    public function activeCreditIsReturned(): void
    {
        $browser = self::createClient();
        $createdCredit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );

        $activeResponse = $this->getCredit($browser);
        self::assertSame(Response::HTTP_OK, $activeResponse->getStatusCode());
        $activeCredit = self::decodeCredit($activeResponse);

        foreach (['duration', 'amount', 'paymentMethod', 'status', 'clientId', 'id'] as $field) {
            self::assertSame($createdCredit[$field], $activeCredit[$field]);
        }
    }

    #[Test]
    public function completedCreditIsNotReturned(): void
    {
        $browser = self::createClient();
        $credit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );

        self::markCreditCompleted($credit['id']);

        $response = $this->getCredit($browser);
        self::assertSame(Response::HTTP_OK, $response->getStatusCode());
        self::assertSame('', $response->getContent());
    }

    #[Test]
    public function newCreditAllowedAfterCompletion(): void
    {
        $browser = self::createClient();
        $completedCredit = $this->assertCreditMatches(
            $this->postCredit($browser, self::BASELINE_PAYLOAD),
            self::BASELINE_PAYLOAD,
            'pending',
            1,
        );
        self::markCreditCompleted($completedCredit['id']);

        $newPayload = [
            ...self::BASELINE_PAYLOAD,
            'duration' => 90,
            'amount' => 50000,
            'paymentMethod' => 'sbp',
        ];
        $newCredit = $this->assertCreditMatches(
            $this->postCredit($browser, $newPayload),
            $newPayload,
            'pending',
            1,
        );
        self::assertNotSame($completedCredit['id'], $newCredit['id']);

        $activeResponse = $this->getCredit($browser);
        self::assertSame(Response::HTTP_OK, $activeResponse->getStatusCode());
        self::assertSame($newCredit, self::decodeCredit($activeResponse));
    }

    private static function markCreditCompleted(int $creditId): void
    {
        $connection = self::getContainer()->get('doctrine')->getConnection();
        $updatedRows = $connection->executeStatement(
            "UPDATE credits SET status = 'completed' WHERE id = ?",
            [$creditId],
        );

        self::assertSame(1, $updatedRows, 'The credit to complete must exist.');
    }

    private function postCredit(KernelBrowser $browser, array $requestData, ?int $clientId = 1): Response
    {
        $browser->request(
            'POST',
            '/credit/create',
            server: self::serverParameters($clientId, true),
            content: json_encode($requestData, JSON_THROW_ON_ERROR),
        );

        return $browser->getResponse();
    }

    private function getCredit(KernelBrowser $browser, ?int $clientId = 1, bool $jsonRequest = false): Response
    {
        $browser->request('GET', '/credit', server: self::serverParameters($clientId, $jsonRequest));

        return $browser->getResponse();
    }

    private static function serverParameters(?int $clientId, bool $jsonRequest): array
    {
        $server = $jsonRequest ? ['CONTENT_TYPE' => 'application/json'] : [];

        if (null !== $clientId) {
            $server['PHP_AUTH_USER'] = (string) $clientId;
            $server['PHP_AUTH_PW'] = '111';
        }

        return $server;
    }

    private function assertCreditMatches(
        Response $response,
        array $payload,
        string $expectedStatus,
        int $expectedClientId,
    ): array {
        self::assertSame(Response::HTTP_CREATED, $response->getStatusCode());
        $credit = self::decodeCredit($response);

        self::assertSame($payload['duration'], $credit['duration']);
        self::assertSame($payload['amount'], $credit['amount']);
        self::assertSame($payload['paymentMethod'], $credit['paymentMethod']);
        self::assertSame($expectedStatus, $credit['status']);
        self::assertSame($expectedClientId, $credit['clientId']);
        self::assertNotNull($credit['id']);

        return $credit;
    }

    private static function decodeCredit(Response $response): array
    {
        return json_decode((string) $response->getContent(), true, flags: JSON_THROW_ON_ERROR);
    }
}
