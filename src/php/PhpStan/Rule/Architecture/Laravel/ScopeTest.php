<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Laravel;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Selector\Selector;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;

/**
 * Enforce Laravel Eloquent scope placement and contract.
 *
 * Classes implementing `Illuminate\Database\Eloquent\Scope` must live under `<root>\Scopes`,
 * and every class in that folder must implement the contract.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(ScopeTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class ScopeTest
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
                [Selector::implements('Illuminate\Database\Eloquent\Scope')],
                'Scopes',
                'Eloquent scopes',
            );

            yield self::buildMustImplementRule(
                Selector::inNamespace($root . '\Scopes'),
                'Illuminate\Database\Eloquent\Scope',
                'Eloquent scopes must implement Illuminate\Database\Eloquent\Scope.',
            );
        }
    }
}
