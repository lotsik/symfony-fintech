<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Controller\ValueResolverInterface;
use Symfony\Component\HttpKernel\ControllerMetadata\ArgumentMetadata;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

final class CurrentClientIdValueResolver implements ValueResolverInterface
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    /**
     * @return list<int>
     */
    public function resolve(Request $request, ArgumentMetadata $argument): array
    {
        if ([] === $argument->getAttributesOfType(CurrentClientId::class)) {
            return [];
        }

        $user = $this->security->getUser();
        if (null === $user) {
            throw new AccessDeniedException('Client is not logged in.');
        }

        return [(int) $user->getUserIdentifier()];
    }
}
