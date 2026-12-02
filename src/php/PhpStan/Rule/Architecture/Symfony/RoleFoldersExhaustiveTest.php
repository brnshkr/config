<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Architecture\Symfony;

use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use PHPat\Test\Attributes\TestRule;
use PHPat\Test\Builder\BuildStep;

/**
 * Require every top-level folder directly under `<root>` to match a known Symfony role.
 *
 * Default whitelist covers the canonical Symfony folders (Command, Controller, DataFixtures,
 * DependencyInjection, Entity, EventListener, EventSubscriber, Form, Message, MessageHandler,
 * Model, Repository, Security\Authenticator, Security\Voter, Serializer, Service, Twig).
 * Override `$allowedFolders` to extend.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @example
 * ```php
 * use Brnshkr\Config\PhpStan;
 *
 * PhpStan::configurePhpAtTest(RoleFoldersExhaustiveTest::class, ['roots' => ['Acme']]);
 * ```
 */
final readonly class RoleFoldersExhaustiveTest
{
    use ArchitectureRuleTrait;

    public const array DEFAULT_ALLOWED_FOLDERS = [
        'Command',
        'Config',
        'Controller',
        'DataFixtures',
        'DependencyInjection',
        'Entity',
        'EventListener',
        'EventSubscriber',
        'Exception',
        'Form',
        'Message',
        'MessageHandler',
        'Middleware',
        'Model',
        'RemoteEvent',
        'Repository',
        'Scheduler',
        'Security\Authenticator',
        'Security\Checker',
        'Security\EntryPoint',
        'Security\Handler',
        'Security\Provider',
        'Security\Voter',
        'Serializer',
        'Service',
        'Twig',
        'Validator',
        'Webhook',
    ];

    /**
     * @internal invoked by PHPat
     *
     * @param non-empty-list<non-empty-string> $roots - root namespaces, one per module
     * @param non-empty-list<non-empty-string> $allowedFolders - whitelisted top-level folder names
     */
    public function __construct(
        private array $roots,
        private array $allowedFolders = self::DEFAULT_ALLOWED_FOLDERS,
    ) {}

    /**
     * @internal
     *
     * @return iterable<BuildStep>
     */
    #[TestRule]
    public function getRules(): iterable
    {
        foreach ($this->roots as $root) {
            yield self::buildRoleFoldersExhaustiveRule($root, $this->allowedFolders, 'Symfony');
        }
    }
}
