<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;

/**
 * Enforce Doctrine data-fixture placement and base class.
 *
 * Classes extending `Doctrine\Bundle\FixturesBundle\Fixture` must live in a `DataFixtures` namespace below `<root>`,
 * and every class in that folder must extend Fixture.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(DataFixtureTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class DataFixtureTest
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
                [Selector::extends('Doctrine\Bundle\FixturesBundle\Fixture')],
                'DataFixtures',
                'Data fixtures',
            );

            yield self::buildMustExtendRule(
                self::selectInRoleNamespace($root, 'DataFixtures'),
                'Doctrine\Bundle\FixturesBundle\Fixture',
                'Data fixtures must extend Doctrine\Bundle\FixturesBundle\Fixture.',
            );
        }
    }
}
