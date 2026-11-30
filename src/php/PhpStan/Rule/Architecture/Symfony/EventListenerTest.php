<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Architecture\UnprefixedAttributeMethodSelector;
use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;
use PHPat\Test\PHPat;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Enforce Symfony event listener placement and method names.
 *
 * Classes carrying `#[AsEventListener]`, `#[AsDoctrineListener]` or `#[AsEntityListener]` on the class or a method
 * must live in an `EventListener` namespace below `<root>`, and a method carrying `#[AsEventListener]` is named
 * `on*` or `__invoke`.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(EventListenerTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class EventListenerTest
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
                    self::selectByAttribute(
                        AsEventListener::class,
                        'Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener',
                        'Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener',
                    ),
                ],
                'EventListener',
                'Event listeners',
            );

            yield PHPat::rule()
                ->classes(Selector::AllOf(
                    Selector::inNamespace($root),
                    new UnprefixedAttributeMethodSelector(AsEventListener::class, 'on'),
                ))
                ->shouldNot()
                ->exist()
                ->because('Event listener methods must start with "on" or be "__invoke".')
            ;
        }
    }
}
