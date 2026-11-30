<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * @internal
 *
 * Passes — listener methods start with "on"
 */
final class LoginListener
{
    #[AsEventListener]
    public function onLogin(): int
    {
        return 0;
    }
}

/**
 * @internal
 *
 * Passes — an invokable listener
 */
final class LogoutListener
{
    #[AsEventListener]
    public function __invoke(): int
    {
        return 0;
    }
}

/**
 * @internal
 *
 * Fails — "online" is no "on" prefix
 */
final class SessionListener
{
    #[AsEventListener]
    public function online(): int
    {
        return 0;
    }
}

/**
 * @internal
 *
 * Fails — a listener method must start with "on"
 */
final class AuditListener
{
    #[AsEventListener]
    public function handleLogin(): int
    {
        return 0;
    }
}
