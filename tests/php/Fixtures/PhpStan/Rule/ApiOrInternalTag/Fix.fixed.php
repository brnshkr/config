<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\ApiOrInternalTag\Fix;

/**
 * @internal
 */
final class Undocumented {}

/**
 * Holds a summary only.
 *
 * @internal
 */
final class Summarized {}

/**
 * Carries other tags.
 *
 * @internal
 *
 * @no-named-arguments
 */
final class Tagged
{
    public function run(string $value): void {}
}

/**
 * @internal
 */
function undocumented(): void {}

/**
 * @internal
 */
const UNDOCUMENTED = 1;

/**
 * @api
 *
 * @internal
 */
final class Conflicting {}
