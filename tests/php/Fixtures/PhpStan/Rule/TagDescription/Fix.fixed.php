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
     * @param string $value - the value to format
     * @param int $width - the width
     * @param bool $isPadded - whether to pad
     *
     * @return string the formatted value
     *
     * @throws RuntimeException when the value is empty
     * @throws LogicException if the width is negative
     */
    public function format(string $value, int $width, bool $isPadded): string
    {
        return $value;
    }

    /**
     * @param string $text - the text, spanning
     *   a second line
     * @param string $url - URL of the page
     */
    public function link(string $text, string $url): void {}
}
