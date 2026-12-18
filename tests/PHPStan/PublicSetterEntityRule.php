<?php

declare(strict_types=1);

namespace App\Tests\PHPStan;

use Doctrine\ORM\Mapping\Entity;
use PhpParser\Node;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassMethodNode;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<InClassMethodNode>
 */
final class PublicSetterEntityRule implements Rule
{
    public function getNodeType(): string
    {
        return InClassMethodNode::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $class = $node->getClassReflection();
        $method = $node->getMethodReflection();

        if ([] === $class->getNativeReflection()->getAttributes(Entity::class)) {
            return [];
        }

        if (!$method->isPublic()) {
            return [];
        }

        $methodName = $method->getName();
        if (1 !== preg_match('/^set[A-Z]/', $methodName)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf(
                'Public setter in entity %s::%s(): change state with a method named after the action (markPending(), rename()), not setX().',
                $class->getName(),
                $methodName,
            ))
                ->identifier('app.entityPublicSetter')
                ->build(),
        ];
    }
}
