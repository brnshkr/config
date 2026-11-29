<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;

/**
 * Enforce Symfony Messenger handler placement and HTTP isolation.
 *
 * Classes carrying `#[AsMessageHandler]` on the class or a method must live in a `MessageHandler` namespace below
 * `<root>`, and handlers may not depend on `Symfony\Component\HttpFoundation` — handlers run outside the HTTP lifecycle
 * (workers, schedulers, etc.).
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(MessageHandlerTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class MessageHandlerTest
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
                [self::selectByAttribute('Symfony\Component\Messenger\Attribute\AsMessageHandler')],
                'MessageHandler',
                'Messenger handlers',
            );

            yield self::buildNamespaceIsolationRule(
                self::selectInRoleNamespace($root, 'MessageHandler'),
                'Symfony\Component\HttpFoundation',
                'Messenger handlers must not depend on Symfony\Component\HttpFoundation.',
            );
        }
    }
}
