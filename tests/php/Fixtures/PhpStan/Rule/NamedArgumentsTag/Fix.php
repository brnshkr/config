<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\NamedArgumentsTag\Fix;

/**
 * Configures a mailer.
 *
 * @api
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
 */
final class Mailer
{
    public function send(string $recipient): void {}
}

final class Bare
{
    public function handle(string $value): void {}
}

function format(string $value): string
{
    return $value;
}
