<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\TagDescription\Fix;

use LogicException;
use RuntimeException;

/**
 * @internal
 */
final class Formatter
{
    /**
     * @param string $value The value to format.
     * @param int $width - the width
     * @param bool $isPadded whether to pad
     *
     * @return string - The formatted value.
     *
     * @throws RuntimeException When the value is empty.
     * @throws LogicException if the width is negative
     */
    public function format(string $value, int $width, bool $isPadded): string
    {
        return $value;
    }

    /**
     * @param string $text The text, spanning
     *   a second line.
     * @param string $url URL of the page
     */
    public function link(string $text, string $url): void {}
}
