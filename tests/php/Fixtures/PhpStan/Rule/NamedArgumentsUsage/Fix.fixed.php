<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\NamedArgumentsUsage\Fix;

/**
 * @named-arguments
 */
final class Settings
{
    public function __construct(
        public string $first = '',
        public string $second = '',
    ) {}

    public static function collect(string ...$values): void {}
}

/**
 * @internal
 */
final class Caller
{
    public function call(): void
    {
        new Settings(first: 'a', second: 'b');
        new Settings(first: 'a', second: 'b');
        Settings::collect('a', 'b');
        new Settings(...['a', 'b']);
    }
}
