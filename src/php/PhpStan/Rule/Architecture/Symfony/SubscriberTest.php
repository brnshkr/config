<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Enforce Symfony event subscriber placement and contract.
 *
 * Classes implementing `Symfony\Component\EventDispatcher\EventSubscriberInterface` must live in an
 * `EventSubscriber` namespace at any depth below `<root>`, and every class there must implement it.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(SubscriberTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class SubscriberTest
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
                [Selector::implements(EventSubscriberInterface::class)],
                'EventSubscriber',
                'Event subscribers',
            );

            yield self::buildMustImplementRule(
                self::selectInRoleNamespace($root, 'EventSubscriber'),
                EventSubscriberInterface::class,
                'Event subscribers must implement Symfony\Component\EventDispatcher\EventSubscriberInterface.',
            );
        }
    }
}
