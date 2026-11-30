<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture;

use Brnshkr\Config\Str;
use Override;
use PHPat\Selector\SelectorInterface;
use PHPStan\Reflection\ClassReflection;

use function sprintf;

/**
 * @internal Brnshkr\Config\PhpStan\Rule
 */
final readonly class UnprefixedAttributeMethodSelector implements SelectorInterface
{
    /**
     * @param non-empty-string $attribute
     * @param non-empty-string $prefix
     */
    public function __construct(
        private string $attribute,
        private string $prefix,
    ) {}

    #[Override]
    public function getName(): string
    {
        return sprintf('%s methods without the "%s" prefix', $this->attribute, $this->prefix);
    }

    #[Override]
    public function matches(ClassReflection $classReflection): bool
    {
        foreach ($classReflection->getNativeReflection()->getMethods() as $method) {
            if ($method->getName() === '__invoke'
                || Str::match($method->getName(), sprintf('/^%s\p{Lu}/', Str::quoteRegex($this->prefix))) !== []) {
                continue;
            }

            foreach ($method->getAttributes() as $attribute) {
                if ($attribute->getName() === $this->attribute) {
                    return true;
                }
            }
        }

        return false;
    }
}
