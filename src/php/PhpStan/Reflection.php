<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan;

use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;

use function array_filter;

/**
 * @internal
 */
final readonly class Reflection
{
    private function __construct() {}

    /**
     * @return array<array-key, Arg>
     */
    public static function getArguments(CallLike $callLike): array
    {
        return array_filter(
            $callLike->getRawArgs(),
            static fn (Node $argument): bool => $argument instanceof Arg,
        );
    }
}
