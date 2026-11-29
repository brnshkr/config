<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;
use Twig\Attribute\AsTwigTest;
use Twig\Extension\ExtensionInterface;

/**
 * Enforce Twig extension placement and contract.
 *
 * Classes named `*Extension` implementing `Twig\Extension\ExtensionInterface`, and classes carrying
 * `#[AsTwigFilter]`, `#[AsTwigFunction]` or `#[AsTwigTest]` on a method, must live in a `Twig` namespace at any depth
 * below `<root>`. A `*Extension` there implements `Twig\Extension\ExtensionInterface` or carries those attributes.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(TwigExtensionTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class TwigExtensionTest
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
        $attributeExtensionSelector = self::selectByAttribute(AsTwigFilter::class, AsTwigFunction::class, AsTwigTest::class);

        foreach ($this->roots as $root) {
            yield self::buildRolePlacementRule(
                $root,
                [
                    Selector::AnyOf(
                        Selector::AllOf(self::selectByClassnameSuffix('Extension'), Selector::implements(ExtensionInterface::class)),
                        $attributeExtensionSelector,
                    ),
                ],
                'Twig',
                'Twig extensions',
            );

            yield self::buildMustImplementRule(
                Selector::AllOf(
                    self::selectInRoleNamespace($root, 'Twig'),
                    self::selectByClassnameSuffix('Extension'),
                    Selector::Not($attributeExtensionSelector),
                ),
                ExtensionInterface::class,
                'Twig extensions must implement Twig\Extension\ExtensionInterface or carry #[AsTwigFilter], #[AsTwigFunction] or #[AsTwigTest].',
            );
        }
    }
}
