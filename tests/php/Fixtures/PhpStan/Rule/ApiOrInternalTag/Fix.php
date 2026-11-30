<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\ApiOrInternalTag\Fix;

final class Undocumented {}

/**
 * Holds a summary only.
 */
final class Summarized {}

/**
 * Carries other tags.
 *
 * @no-named-arguments
 */
final class Tagged
{
    public function run(string $value): void {}
}

function undocumented(): void {}

const UNDOCUMENTED = 1;

/**
 * @api
 *
 * @internal
 */
final class Conflicting {}
