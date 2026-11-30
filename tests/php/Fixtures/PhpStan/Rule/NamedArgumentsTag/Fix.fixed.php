<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\NamedArgumentsTag\Fix;

/**
 * Configures a mailer.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @see Mailer
 */
final class Settings
{
    public function __construct(
        public string $dsn = '',
    ) {}
}

/**
 * Sends a mail.
 *
 * @no-named-arguments
 */
final class Mailer
{
    public function send(string $recipient): void {}
}

/**
 * @no-named-arguments
 */
final class Bare
{
    public function handle(string $value): void {}
}

/**
 * @no-named-arguments
 */
function format(string $value): string
{
    return $value;
}
