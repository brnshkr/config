<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture;

use Override;
use PHPat\Selector\SelectorInterface;
use PHPStan\Reflection\ClassReflection;

/**
 * @internal Brnshkr\Config\PhpStan\Rule
 */
final readonly class MethodAttributeSelector implements SelectorInterface
{
    /**
     * @param non-empty-string $attribute
     */
    public function __construct(
        private string $attribute,
    ) {}

    #[Override]
    public function getName(): string
    {
        return $this->attribute;
    }

    #[Override]
    public function matches(ClassReflection $classReflection): bool
    {
        foreach ($classReflection->getNativeReflection()->getMethods() as $method) {
            foreach ($method->getAttributes() as $attribute) {
                if ($attribute->getName() === $this->attribute) {
                    return true;
                }
            }
        }

        return false;
    }
}
