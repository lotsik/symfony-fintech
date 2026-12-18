<?php

declare(strict_types=1);

namespace App\Tests\PHPStan;

use Doctrine\ORM\Mapping\Entity;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassNode>
 */
final class EmptyConstructorEntityRule implements Rule
{
    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $entityAttributes = $class->getNativeReflection()->getAttributes(Entity::class);

        if ([] === $entityAttributes || $class->isAbstract()) {
            return [];
        }

        $parameters = [];
        if ($class->hasConstructor()) {
            $parameters = $class->getConstructor()->getOnlyVariant()->getParameters();
        }

        $requiredParameters = array_filter(
            $parameters,
            static fn ($parameter): bool => !$parameter->isOptional(),
        );

        if ([] !== $requiredParameters) {
            return [];
        }

        $error = RuleErrorBuilder::message(sprintf(
            'Entity %s can be created without arguments: pass its required state to the constructor (new Client($firstName, $lastName)), not set it after new.',
            $class->getName(),
        ))
            ->identifier('app.entityEmptyConstructor')
            ->build();

        return [$error];
    }
}
