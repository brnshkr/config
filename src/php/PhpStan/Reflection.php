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

    public static function getArgument(CallLike $callLike, int $position, string $name): ?Arg
    {
        $arguments = self::getArguments($callLike);

        foreach ($arguments as $argument) {
            if ($argument->name?->toString() === $name) {
                return $argument;
            }
        }

        $argument = $arguments[$position] ?? null;

        return $argument?->name === null ? $argument : null;
    }
}
