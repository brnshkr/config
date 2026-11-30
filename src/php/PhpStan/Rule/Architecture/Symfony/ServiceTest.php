<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;

/**
 * Enforce Symfony service layer isolation from HTTP and controllers.
 *
 * Checks every `Service` namespace at any depth below `<root>`:
 *   - Services may not depend on a `Controller` namespace — services are not called upward.
 *   - With `$areServicesHttpAgnostic`, services may not depend on `Symfony\Component\HttpFoundation` either.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(ServiceTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class ServiceTest
{
    use ArchitectureRuleTrait;

    /**
     * @internal invoked by PHPat
     *
     * @param non-empty-list<non-empty-string> $roots - root namespaces, one per module
     * @param bool $areServicesHttpAgnostic - whether services must not depend on `Symfony\Component\HttpFoundation`
     */
    public function __construct(
        private array $roots,
        private bool $areServicesHttpAgnostic = false,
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
            if ($this->areServicesHttpAgnostic) {
                yield self::buildNamespaceIsolationRule(
                    self::selectInRoleNamespace($root, 'Service'),
                    'Symfony\Component\HttpFoundation',
                    'Services must not depend on Symfony\Component\HttpFoundation; services must be HTTP-agnostic.',
                );
            }

            yield self::buildNamespaceIsolationRule(
                self::selectInRoleNamespace($root, 'Service'),
                self::selectInRoleNamespace($root, 'Controller'),
                'Services must not depend on controllers; services are not called upward.',
            );
        }
    }
}
