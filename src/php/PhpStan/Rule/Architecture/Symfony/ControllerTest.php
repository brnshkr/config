<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;

/**
 * Enforce Symfony controller placement and EntityManager isolation.
 *
 * Classes named `*Controller`, or carrying `#[AsController]` or `#[Route]` on the class or a method, must live in a
 * `Controller` namespace below `<root>`, and controllers may not depend on `Doctrine\ORM\EntityManagerInterface` — use repositories or services instead.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(ControllerTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class ControllerTest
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
                [
                    Selector::AnyOf(
                        self::selectByClassnameSuffix('Controller'),
                        self::selectByAttribute(
                            'Symfony\Component\HttpKernel\Attribute\AsController',
                            'Symfony\Component\Routing\Attribute\Route',
                        ),
                    ),
                ],
                'Controller',
                'Controllers',
            );

            yield self::buildClassIsolationRule(
                self::selectInRoleNamespace($root, 'Controller'),
                'Doctrine\ORM\EntityManagerInterface',
                'Controllers must not depend on Doctrine\ORM\EntityManagerInterface.',
            );
        }
    }
}
