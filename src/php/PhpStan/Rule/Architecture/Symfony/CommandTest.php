<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;

/**
 * Enforce Symfony Console command placement, base class and HTTP isolation.
 *
 * Classes named `*Command` or carrying `#[AsCommand]` on the class or a method must live in a `Command` namespace at
 * any depth below `<root>`. A `*Command` there extends `Symfony\Component\Console\Command\Command` or carries
 * `#[AsCommand]`, and commands may not depend on `Symfony\Component\HttpFoundation` — console commands run outside
 * the HTTP lifecycle.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(CommandTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class CommandTest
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
                [Selector::AnyOf(self::selectByClassnameSuffix('Command'), self::selectByAttribute(AsCommand::class))],
                'Command',
                'Console commands',
            );

            yield self::buildMustExtendRule(
                Selector::AllOf(
                    self::selectInRoleNamespace($root, 'Command'),
                    self::selectByClassnameSuffix('Command'),
                    Selector::Not(self::selectByAttribute(AsCommand::class)),
                ),
                Command::class,
                'Console commands must extend Symfony\Component\Console\Command\Command or carry #[AsCommand].',
            );

            yield self::buildNamespaceIsolationRule(
                self::selectInRoleNamespace($root, 'Command'),
                'Symfony\Component\HttpFoundation',
                'Console commands must not depend on Symfony\Component\HttpFoundation.',
            );
        }
    }
}
