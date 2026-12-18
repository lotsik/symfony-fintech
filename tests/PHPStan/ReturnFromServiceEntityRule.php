<?php

declare(strict_types=1);

namespace App\Tests\PHPStan;

use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\VerbosityLevel;

/**
 * @implements Rule<InClassMethodNode>
 */
final class ReturnFromServiceEntityRule implements Rule
{
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $method = $node->getMethodReflection();
        $className = $class->getName();

        if (!str_starts_with($className, 'App\\Service\\') || !$method->isPublic()) {
            return [];
        }

        $returnType = $method->getOnlyVariant()->getReturnType();
        $entityReferences = array_filter(
            $returnType->getReferencedClasses(),
            static fn (string $referencedClass): bool => str_starts_with($referencedClass, 'App\\Entity\\'),
        );

        if ([] === $entityReferences) {
            return [];
        }

        $describedType = $returnType->describe(VerbosityLevel::typeOnly());

        return [
            RuleErrorBuilder::message(sprintf(
                'Service method %s::%s() returns %s: map the entity to a DTO, it must not leave the service.',
                $className,
                $method->getName(),
                $describedType,
            ))
                ->identifier('app.serviceReturnsEntity')
                ->build(),
        ];
    }
}
