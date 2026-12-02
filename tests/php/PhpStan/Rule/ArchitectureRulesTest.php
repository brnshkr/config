<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\PhpStan\Rule;

use Brnshkr\Config\ComposerJson;
use Brnshkr\Config\File;
use Brnshkr\Config\Json;
use Brnshkr\Config\PhpStan;
use Brnshkr\Config\PhpStan\Rule\Architecture\Architecture;
use Brnshkr\Config\PhpStan\Rule\Architecture\MethodAttributeSelector;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\CommandTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\ControllerTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\DependencyInjectionTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\EventListenerTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\FormTypeTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\MessageHandlerTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\MessageTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\RoleFoldersExhaustiveTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\ServiceTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\SubscriberTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\TwigComponentTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\Symfony\TwigExtensionTest;
use Brnshkr\Config\PhpStan\Rule\Architecture\UnprefixedAttributeMethodSelector;
use Brnshkr\Config\PhpStan\Rule\Trait\ArchitectureRuleTrait;
use Brnshkr\Config\Str;
use Override;
use PHPat\Rule\Assertion\Declaration\Exists\ExistsRule;
use PHPat\Rule\Assertion\Declaration\IsFinal\IsFinalRule;
use PHPat\Rule\Assertion\Declaration\IsReadonly\IsReadonlyRule;
use PHPat\Rule\Assertion\Declaration\Named\ClassnameRule;
use PHPat\Rule\Assertion\Relation\Depend\MethodParamRule;
use PHPat\Rule\Assertion\Relation\Extend\ParentClassRule;
use PHPat\Rule\Assertion\Relation\Implement\ImplementedInterfacesRule;
use PhpParser\Node;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Twig\Extension\ExtensionInterface;

use function array_column;
use function array_map;
use function sprintf;

/**
 * @internal
 *
 * @extends RuleTestCase<Rule<Node>>
 */
#[CoversClass(Architecture::class)]
#[CoversClass(CommandTest::class)]
#[CoversClass(ControllerTest::class)]
#[CoversClass(DependencyInjectionTest::class)]
#[CoversClass(EventListenerTest::class)]
#[CoversClass(FormTypeTest::class)]
#[CoversClass(MessageHandlerTest::class)]
#[CoversClass(MessageTest::class)]
#[CoversClass(MethodAttributeSelector::class)]
#[CoversClass(ServiceTest::class)]
#[CoversClass(SubscriberTest::class)]
#[CoversClass(TwigComponentTest::class)]
#[CoversClass(TwigExtensionTest::class)]
#[CoversClass(UnprefixedAttributeMethodSelector::class)]
#[CoversTrait(ArchitectureRuleTrait::class)]
#[UsesClass(ComposerJson::class)]
#[UsesClass(File::class)]
#[UsesClass(Json::class)]
#[UsesClass(PhpStan::class)]
#[UsesClass(Str::class)]
final class ArchitectureRulesTest extends RuleTestCase
{
    private const string FIXTURE_DIRECTORY = __DIR__ . '/../../Fixtures/PhpStan/Rule/Architecture';
    private const string ROOT              = 'Brnshkr\Config\Tests\Fixtures\PhpStan\Rule\Architecture';

    /**
     * @var class-string<Rule<Node>>
     */
    private string $ruleClass = IsFinalRule::class;

    /**
     * @param class-string<Rule<Node>> $ruleClass
     * @param list<string> $fixtureFiles
     * @param list<array{
     *     0: string,
     *     1: int,
     *     2: string,
     * }> $expectedErrors
     */
    #[DataProvider('provideRuleReportsOnlyConcreteClassesCases')]
    public function testRuleReportsOnlyConcreteClasses(string $ruleClass, array $fixtureFiles, array $expectedErrors): void
    {
        $this->ruleClass = $ruleClass;

        $this->analyse(
            array_map(static fn (string $fixtureFile): string => self::FIXTURE_DIRECTORY . '/' . $fixtureFile, $fixtureFiles),
            $expectedErrors,
        );
    }

    /**
     * @return iterable<string, array{
     *     0: class-string<Rule<Node>>,
     *     1: list<string>,
     *     2: list<array{
     *         0: string,
     *         1: int,
     *         2: string,
     *     }>,
     * }>
     */
    public static function provideRuleReportsOnlyConcreteClassesCases(): iterable
    {
        yield 'final skips abstract classes, interfaces and enums' => [
            IsFinalRule::class,
            ['DependencyInjection/Extensions.php', 'Message/Messages.php'],
            [
                [
                    self::ROOT . '\DependencyInjection\UserExtension should be final',
                    23,
                    'DI extension classes must be final.',
                ],
                [
                    self::ROOT . '\Message\WelcomeUserMessage should be final',
                    44,
                    'Messenger messages must be final; they are sealed value objects.',
                ],
            ],
        ];

        yield 'readonly skips abstract classes, interfaces and enums' => [
            IsReadonlyRule::class,
            ['Message/Messages.php'],
            [
                [
                    self::ROOT . '\Message\WelcomeUserMessage should be readonly',
                    44,
                    'Messenger messages must be readonly; they are immutable data bags passed on the bus.',
                ],
            ],
        ];

        yield 'implement skips interfaces and attribute extensions' => [
            ImplementedInterfacesRule::class,
            ['DependencyInjection/Compiler/Passes.php', 'EventSubscriber/Subscribers.php', 'Twig/Extensions.php'],
            [
                [
                    self::ROOT . '\DependencyInjection\Compiler\RegisterUserPass should implement ' . CompilerPassInterface::class,
                    19,
                    'Compiler passes must implement ' . CompilerPassInterface::class . '.',
                ],
                [
                    self::ROOT . '\EventSubscriber\LoginEventSubscriber should implement ' . EventSubscriberInterface::class,
                    28,
                    'Event subscribers must implement ' . EventSubscriberInterface::class . '.',
                ],
                [
                    self::ROOT . '\Twig\BrokenExtension should implement ' . ExtensionInterface::class,
                    28,
                    'Twig extensions must implement ' . ExtensionInterface::class . ' or carry #[AsTwigFilter], #[AsTwigFunction] or #[AsTwigTest].',
                ],
            ],
        ];

        yield 'extend skips interfaces, enums, helpers and attribute extensions' => [
            ParentClassRule::class,
            [
                'Command/Commands.php',
                'Command/Enum/Columns.php',
                'Command/Helper/Writers.php',
                'DependencyInjection/Extensions.php',
                'News/Command/Commands.php',
                'Twig/Extensions.php',
            ],
            [
                [
                    self::ROOT . '\Command\SyncUserCommand should extend ' . Command::class,
                    21,
                    'Console commands must extend ' . Command::class . ' or carry #[AsCommand].',
                ],
                [
                    self::ROOT . '\News\Command\ImportArticleCommand should extend ' . Command::class,
                    12,
                    'Console commands must extend ' . Command::class . ' or carry #[AsCommand].',
                ],
            ],
        ];

        yield 'roles live in a role folder at any depth' => [
            ClassnameRule::class,
            [
                'Entity/Subscribers.php',
                'EventSubscriber/Subscribers.php',
                'News/Command/Commands.php',
                'News/Controller/Controllers.php',
                'Ui/AttributeRoles.php',
                'Ui/Controllers.php',
            ],
            [
                self::buildPlacementError('Ui\StrayController', 12, 'Controller', 'Controllers'),
                self::buildPlacementError('Ui\LoginListener', 21, 'EventListener', 'Event listeners'),
                self::buildPlacementError('EventSubscriber\LoginEventSubscriber', 28, 'EventListener', 'Event listeners'),
                self::buildPlacementError('Ui\SearchIndexer', 35, 'EventListener', 'Event listeners'),
                self::buildPlacementError('Ui\AuditHandler', 43, 'EventSubscriber', 'Event subscribers'),
                self::buildPlacementError('Ui\UserCommands', 56, 'Command', 'Console commands'),
                self::buildPlacementError('Ui\EmailHandlers', 70, 'MessageHandler', 'Messenger handlers'),
                self::buildPlacementError('Ui\UserFormatter', 84, 'Twig', 'Twig extensions'),
                self::buildPlacementError('Ui\ShowUser', 98, 'Controller', 'Controllers'),
                self::buildPlacementError('Ui\UserAutocompleteField', 112, 'Form\Type', 'Form types'),
            ],
        ];

        yield 'services may wrap the request by default' => [
            MethodParamRule::class,
            ['Service/RequestHelpers.php'],
            [],
        ];

        yield 'components live under Twig\Components' => [
            ClassnameRule::class,
            ['Twig/Components/Components.php', 'Ui/Components.php'],
            [
                self::buildPlacementError('Ui\EmailBadge', 14, 'Twig\Components', 'Twig components'),
            ],
        ];

        yield 'Twig\Components holds only components' => [
            ExistsRule::class,
            ['Twig/Components/Components.php'],
            [
                [
                    self::ROOT . '\Twig\Components\UserFormatter should not exist',
                    38,
                    'Classes under ' . self::ROOT . '\Twig\Components must carry #[AsTwigComponent] or #[AsLiveComponent].',
                ],
            ],
        ];

        yield 'listener methods start with on' => [
            ExistsRule::class,
            ['EventListener/Listeners.php'],
            [
                [
                    self::ROOT . '\EventListener\SessionListener should not exist',
                    42,
                    'Event listener methods must start with "on" or be "__invoke".',
                ],
                [
                    self::ROOT . '\EventListener\AuditListener should not exist',
                    56,
                    'Event listener methods must start with "on" or be "__invoke".',
                ],
            ],
        ];
    }

    public function testSymfonyModulesAddTheirFolderCheckOnTopOfTheRootRules(): void
    {
        $flat    = Architecture::symfony(root: 'Acme');
        $modular = Architecture::symfony(root: 'Acme', modules: ['User'], areServicesHttpAgnostic: true);

        $argumentsByClass = array_column($modular, 'arguments', 'class');

        self::assertSame(['roots' => ['Acme']], $argumentsByClass[ControllerTest::class] ?? null);
        self::assertSame(['roots' => ['Acme\User']], $argumentsByClass[RoleFoldersExhaustiveTest::class] ?? null);
        self::assertSame(
            ['roots' => ['Acme'], 'areServicesHttpAgnostic' => true],
            $argumentsByClass[ServiceTest::class] ?? null,
        );

        foreach ($flat as $service) {
            self::assertContains($service, Architecture::symfony(root: 'Acme', modules: ['User']));
        }
    }

    /**
     * @return list<string>
     */
    #[Override]
    public static function getAdditionalConfigFiles(): array
    {
        return [self::FIXTURE_DIRECTORY . '/phpat.neon'];
    }

    #[Override]
    protected function getRule(): Rule
    {
        return self::getContainer()->getByType($this->ruleClass);
    }

    /**
     * @return array{
     *     0: string,
     *     1: int,
     *     2: string,
     * }
     */
    private static function buildPlacementError(string $class, int $line, string $segment, string $noun): array
    {
        return [
            self::ROOT . '\\' . $class . ' should be named matching the regex /^'
                . Str::quoteRegex(self::ROOT) . '\\\(?:[^\\\]+\\\)*' . Str::quoteRegex($segment) . '\\\.+$/',
            $line,
            sprintf('%s must reside in %s\…\%s\*.', $noun, self::ROOT, $segment),
        ];
    }
}
