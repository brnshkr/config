<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\Service;

use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @internal
 *
 * Passes — a service may wrap the request by default
 */
final readonly class RequestHelper
{
    public function __construct(
        private RequestStack $requestStack,
    ) {}
}
