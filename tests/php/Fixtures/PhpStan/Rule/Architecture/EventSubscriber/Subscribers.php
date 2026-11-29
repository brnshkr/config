<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\EventSubscriber;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * @internal
 *
 * Passes — a subscriber implements the interface
 */
final class MailerEventSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['acme.login' => 'onLogin'];
    }
}

/**
 * @internal
 *
 * Fails — a converted listener left among the subscribers implements no interface
 */
final class LoginEventSubscriber
{
    #[AsEventListener]
    public function onLogin(): int
    {
        return 0;
    }
}
