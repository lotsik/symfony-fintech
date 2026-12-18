<?php

declare(strict_types=1);

namespace App\Controller;

use App\DTO\ClientCreateDTO;
use App\Security\CurrentClientId;
use App\Service\ClientService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\Encoder\JsonEncoder;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\SerializerInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class ClientController extends AbstractController
{
    public function __construct(
        private readonly ClientService $clientService,
    ) {
    }

    #[Route(path: '/client', methods: ['GET'])]
    public function get(#[CurrentClientId] int $clientId): JsonResponse
    {
        $client = $this->clientService->findById($clientId);
        if (null === $client) {
            return $this->json(null, Response::HTTP_UNAUTHORIZED);
        }

        return $this->json($client, Response::HTTP_OK);
    }

    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/client/create', methods: ['POST'])]
    public function create(
        Request $request,
        ValidatorInterface $validator,
        SerializerInterface $serializer,
    ): JsonResponse {
        try {
            $clientCreateDTO = $serializer->deserialize(
                $request->getContent(),
                ClientCreateDTO::class,
                JsonEncoder::FORMAT,
            );
        } catch (ExceptionInterface) {
            return $this->json(null, Response::HTTP_BAD_REQUEST);
        }

        $errors = $validator->validate($clientCreateDTO);
        if (count($errors) > 0) {
            return $this->json(['error' => (string) $errors], Response::HTTP_BAD_REQUEST);
        }

        $client = $this->clientService->create($clientCreateDTO);

        return $this->json($client, Response::HTTP_CREATED);
    }
}
