<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture\Ui;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Autocomplete\Form\AsEntityAutocompleteField;
use Twig\Attribute\AsTwigFunction;

/**
 * @internal
 *
 * Fails — a method listener belongs in an EventListener namespace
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
 * Fails — a Doctrine listener belongs in an EventListener namespace
 */
#[AsDoctrineListener(event: 'postPersist')]
final class SearchIndexer {}

/**
 * @internal
 *
 * Fails — a subscriber is found by its interface, whatever its name
 */
final class AuditHandler implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['acme.login' => 'onLogin'];
    }
}

/**
 * @internal
 *
 * Fails — method commands belong in a Command namespace
 */
final class UserCommands
{
    #[AsCommand('acme:user:create')]
    public function create(): int
    {
        return 0;
    }
}

/**
 * @internal
 *
 * Fails — a method handler belongs in a MessageHandler namespace
 */
final class EmailHandlers
{
    #[AsMessageHandler]
    public function sendWelcome(): int
    {
        return 0;
    }
}

/**
 * @internal
 *
 * Fails — an attribute Twig extension belongs in a Twig namespace
 */
final class UserFormatter
{
    #[AsTwigFunction('user_name')]
    public function formatName(): string
    {
        return '';
    }
}

/**
 * @internal
 *
 * Fails — a routed class belongs in a Controller namespace
 */
final class ShowUser
{
    #[Route('/users/{id}')]
    public function __invoke(): int
    {
        return 0;
    }
}

/**
 * @internal
 *
 * Fails — an autocomplete field belongs in a Form\Type namespace
 */
#[AsEntityAutocompleteField]
final class UserAutocompleteField {}
