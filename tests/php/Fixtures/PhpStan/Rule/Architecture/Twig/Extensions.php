<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\Twig;

use Twig\Attribute\AsTwigFilter;

/**
 * @internal
 *
 * Passes — an attribute extension needs no base class
 */
final class DateExtension
{
    #[AsTwigFilter('date_short')]
    public function formatShort(string $date): string
    {
        return $date;
    }
}

/**
 * @internal
 *
 * Fails — an extension implements the Twig interface or carries attributes
 */
final class BrokenExtension {}
