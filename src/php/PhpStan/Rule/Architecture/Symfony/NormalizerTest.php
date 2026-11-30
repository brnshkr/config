<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Enforce Symfony Serializer normalizer placement and contract.
 *
 * Classes named `*Normalizer` must live in a `Serializer` namespace below `<root>`, and every class in that
 * folder must implement `Symfony\Component\Serializer\Normalizer\NormalizerInterface`.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(NormalizerTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class NormalizerTest
{
    use ArchitectureRuleTrait;

    /**
     * @internal invoked by PHPat
     *
     * @param non-empty-list<non-empty-string> $roots - root namespaces, one per module
     */
    public function __construct(
        private array $roots,
    ) {}

    /**
     * @internal
     *
     * @return iterable<BuildStep>
     */
    #[TestRule]
    public function getRules(): iterable
    {
        foreach ($this->roots as $root) {
            yield self::buildRolePlacementRule(
                $root,
                [self::selectByClassnameSuffix('Normalizer')],
                'Serializer',
                'Normalizers',
            );

            yield self::buildMustImplementRule(
                self::selectInRoleNamespace($root, 'Serializer'),
                NormalizerInterface::class,
                'Serializer classes must implement Symfony\Component\Serializer\Normalizer\NormalizerInterface.',
            );
        }
    }
}
