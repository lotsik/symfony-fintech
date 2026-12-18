<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\CreditCreateDTO;
use App\Exception\Domain\ClientNotFoundException;
use App\Exception\Domain\CreditNotFoundException;
use App\Exception\Domain\DuplicateCreditException;
use App\Security\CurrentClientId;
use App\Service\CreditService;
use Exception;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class CreditController extends AbstractController
{
    public function __construct(
        private readonly CreditService $creditService,
    ) {
    }

    #[Route(path: '/credit', methods: ['GET'])]
    public function get(
        #[CurrentClientId] int $clientId,
    ): Response {
        try {
            $credit = $this->creditService->findByClientId($clientId);
        } catch (ClientNotFoundException) {
            return $this->json(null, Response::HTTP_UNAUTHORIZED);
        } catch (DuplicateCreditException) {
            return $this->json(null, Response::HTTP_CONFLICT);
        } catch (CreditNotFoundException) {
            return new Response('', Response::HTTP_OK);
        }

        return $this->json($credit, Response::HTTP_OK);
    }

    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/credit/otp', methods: ['POST'])]
    public function requestOtp(
        #[CurrentClientId] int $clientId,
    ): JsonResponse {
        try {
            $credit = $this->creditService->changeCreditState($clientId);
        } catch (ClientNotFoundException) {
            return $this->json(null, Response::HTTP_UNAUTHORIZED);
        } catch (DuplicateCreditException) {
            return $this->json(null, Response::HTTP_CONFLICT);
        } catch (CreditNotFoundException) {
            return $this->json(null, Response::HTTP_NOT_FOUND);
        }

        return $this->json($credit, Response::HTTP_OK);
    }

    /**
     * @throws Exception
     */
    #[Route(path: '/credit/create', methods: ['POST'])]
    public function create(
        #[CurrentClientId] int $clientId,
        SerializerInterface $serializer,
        ValidatorInterface $validator,
        Request $request,
    ): JsonResponse {
        try {
            $creditCreateDTO = $serializer->deserialize(
                $request->getContent(),
                CreditCreateDTO::class,
                JsonEncoder::FORMAT,
            );
        } catch (ExceptionInterface) {
            return $this->json(null, Response::HTTP_BAD_REQUEST);
        }

        $errors = $validator->validate($creditCreateDTO);
        if (count($errors) > 0) {
            return $this->json(['error' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        try {
            $credit = $this->creditService->createAndRequestOtp($creditCreateDTO, $clientId);
        } catch (ClientNotFoundException) {
            return $this->json(null, Response::HTTP_UNAUTHORIZED);
        } catch (DuplicateCreditException|CreditNotFoundException) {
            return $this->json(null, Response::HTTP_CONFLICT);
        }

        return $this->json($credit, Response::HTTP_CREATED);
    }
}
