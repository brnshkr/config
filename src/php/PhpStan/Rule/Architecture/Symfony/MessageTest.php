<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;
use PHPat\Test\PHPat;

/**
 * Enforce Symfony Messenger message placement and immutability.
 *
 * Classes named `*Message` must live under `<root>\Message`, and every concrete class in that
 * folder must be `final` and `readonly` — messages are sealed, immutable data bags passed on the bus.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(MessageTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class MessageTest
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
            yield self::buildPlacementRule(
                $root,
                [self::selectByClassnameSuffix('Message')],
                'Message',
                'Messenger messages',
            );

            yield PHPat::rule()
                ->classes(self::selectInstantiableClasses(Selector::inNamespace($root . '\Message')))
                ->should()
                ->beFinal()
                ->because('Messenger messages must be final; they are sealed value objects.')
            ;

            yield PHPat::rule()
                ->classes(self::selectInstantiableClasses(Selector::inNamespace($root . '\Message')))
                ->should()
                ->beReadonly()
                ->because('Messenger messages must be readonly; they are immutable data bags passed on the bus.')
            ;
        }
    }
}
