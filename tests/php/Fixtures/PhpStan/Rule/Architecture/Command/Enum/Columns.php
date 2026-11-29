<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\Command\Enum;

/**
 * @internal
 *
 * Passes — an enum below the command folder is no command
 */
enum ReportColumn
{
    case Title;
}
