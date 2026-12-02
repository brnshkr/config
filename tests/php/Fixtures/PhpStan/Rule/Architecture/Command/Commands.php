<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\Command;

use Symfony\Component\Console\Attribute\AsCommand;

/**
 * @internal
 *
 * Passes — an interface cannot extend the console command
 */
interface UserCommandInterface {}

/**
 * @internal
 *
 * Fails — a command must extend the console command
 */
final class SyncUserCommand {}

/**
 * @internal
 *
 * Passes — an invokable command needs no base class
 */
#[AsCommand('acme:user:create')]
final class CreateUserCommand
{
    public function __invoke(): int
    {
        return 0;
    }
}
