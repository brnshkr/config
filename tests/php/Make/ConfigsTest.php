<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Make;

use Brnshkr\Config\Json;
use Brnshkr\Config\Str;
use Brnshkr\Config\Tests\Make\Trait\ContainerTrait;
use Brnshkr\Config\Tests\Trait\PackageNameTrait;
use PHPUnit\Framework\Attributes\After;
use PHPUnit\Framework\Attributes\Before;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\AI\Mate\Agent\AgentInstructionsMaterializer;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Finder;

use function array_column;
use function array_keys;
use function array_values;
use function is_readable;
use function md5_file;
use function sprintf;

/**
 * @internal
 */
#[CoversNothing]
final class ConfigsTest extends TestCase
{
    use ContainerTrait;
    use PackageNameTrait;

    private const string CONFIGS_DIRECTORY  = __DIR__ . '/../Fixtures/Make/Configs';
    private const string TSCONFIG_DIRECTORY = __DIR__ . '/../Fixtures/Make/Typescript';
    private const string FALLBACK_DIRECTORY = __DIR__ . '/../Fixtures/Make/ConfigFallback';
    private const string VENDOR_DIRECTORY   = __DIR__ . '/../Fixtures/Make/ConfigVendor';
    private const string SEARCH_DIRECTORY   = __DIR__ . '/../Fixtures/Make/ConfigSearch';
    private const string GUARD_DIRECTORY    = __DIR__ . '/../Fixtures/Make/Guard';
    private const string COMPOSER_DIRECTORY = __DIR__ . '/../Fixtures/Make/ComposerDirectories';
    private const string LAYOUT_DIRECTORY   = __DIR__ . '/../Fixtures/Make/ConfigLayout';

    private const array MOVED_DIRECTORIES = [
        'CACHE_DIR'  => 'var/cache',
        'CONFIG_DIR' => 'tools/conf',
    ];

    #[Before]
    #[After]
    public function removeWhatTheContainerRunsWrote(): void
    {
        $writtenPaths = [
            self::CONFIGS_DIRECTORY . '/conf/php-cs-fixer.dist.php',
            self::CONFIGS_DIRECTORY . '/conf/php-cs-fixer.php',
            self::CONFIGS_DIRECTORY . '/conf/phpstan.dist.php',
            self::CONFIGS_DIRECTORY . '/conf/phpstan.php',
            self::CONFIGS_DIRECTORY . '/conf/phpunit.dist.xml',
            self::CONFIGS_DIRECTORY . '/conf/phpunit.xml',
            self::CONFIGS_DIRECTORY . '/conf/twig-cs-fixer.dist.php',
            self::CONFIGS_DIRECTORY . '/conf/twig-cs-fixer.php',
            self::TSCONFIG_DIRECTORY . '/conf',
            self::TSCONFIG_DIRECTORY . '/tsconfig.json',
        ];

        foreach ([self::CONFIGS_DIRECTORY, self::TSCONFIG_DIRECTORY] as $fixtureDirectory) {
            foreach (['.editorconfig', '.gitattributes', '.gitignore', '.vscode', 'bunfig.toml'] as $writtenName) {
                $writtenPaths[] = $fixtureDirectory . '/' . $writtenName;
            }
        }

        (new Filesystem())->remove($writtenPaths);
    }

    public function testMissingConfigurationNamesThePathAndTheVariable(): void
    {
        $result = $this->runMake(['phpstan'], directory: self::GUARD_DIRECTORY, doExpectFailure: true);

        self::assertStringContainsString('`./conf/phpstan.dist.php` is missing', $result);
        self::assertStringContainsString('PHP_STAN_CONFIG', $result);
    }

    public function testGuardedPathIsTheOneOnThisMachineWhenTheToolsRunElsewhere(): void
    {
        $result = $this->runMake(
            ['phpstan', 'APP_DIR=/app', 'PHP_STAN_CONFIG=/app/conf/phpstan.php'],
            directory: self::GUARD_DIRECTORY,
            doExpectFailure: true,
        );

        self::assertStringContainsString('`./conf/phpstan.php` from `PHP_STAN_CONFIG` is missing', $result);
        self::assertStringNotContainsString('/app/conf/phpstan.php', $result);
    }

    public function testConfigsWritesOnlyWhatTheProjectIsMissing(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $created          = $this->runMake(['configs', 'tools'], directory: $configsDirectory);
        $kept             = $this->runMake(['configs', 'tools'], directory: $configsDirectory);

        self::assertStringContainsString('[acme/configs] Created', $created);
        self::assertStringContainsString('already exists', $kept);
        self::assertStringNotContainsString('Created', $kept);
        self::assertFileExists($configsDirectory . '/conf/phpstan.dist.php');
        self::assertFileDoesNotExist($configsDirectory . '/conf/phpstan.php');
        self::assertFileDoesNotExist($configsDirectory . '/conf/twig-cs-fixer.dist.php');
    }

    public function testTheTypescriptProjectIsWrittenToConfAndLinkedFromTheRoot(): void
    {
        $typescriptDirectory = $this->getFixtureCopy(self::TSCONFIG_DIRECTORY);
        $created             = $this->runMake(['configs'], directory: $typescriptDirectory);
        $kept                = $this->runMake(['configs'], directory: $typescriptDirectory);

        self::assertStringContainsString('Created `./conf/tsconfig.app.json`.', $created);
        self::assertStringContainsString('Linked `./tsconfig.json` to `./conf/tsconfig.app.json`.', $created);
        self::assertStringNotContainsString('`./tsconfig.json`', $kept);
        self::assertSame('conf/tsconfig.app.json', (new Filesystem())->readlink($typescriptDirectory . '/tsconfig.json'));
    }

    public function testARepositoryWithoutComposerGetsNoExportLines(): void
    {
        $typescriptDirectory = $this->getFixtureCopy(self::TSCONFIG_DIRECTORY);

        $this->runMake(['configs'], directory: $typescriptDirectory);

        $gitattributes = (new Filesystem())->readFile($typescriptDirectory . '/.gitattributes');

        self::assertStringNotContainsString('export-ignore', $gitattributes);
        self::assertStringEndsWith("linguist-vendored\n###< brnshkr/config ###\n", $gitattributes);
    }

    public function testTheSvelteExtensionIsRecommendedWhileSvelteIsInstalled(): void
    {
        $typescriptDirectory = $this->getFixtureCopy(self::TSCONFIG_DIRECTORY);
        $extensionsPath      = $typescriptDirectory . '/.vscode/extensions.json';

        $this->runMake(['configs', 'vscode-extensions'], directory: $typescriptDirectory);

        $withoutSvelte = (new Filesystem())->readFile($extensionsPath);

        (new Filesystem())->mkdir($typescriptDirectory . '/node_modules/svelte');
        $this->runMake(['configs', 'vscode-extensions'], directory: $typescriptDirectory);

        self::assertStringNotContainsString('svelte.svelte-vscode', $withoutSvelte);
        self::assertStringContainsString("    // Frameworks\n    \"svelte.svelte-vscode\"\n", (new Filesystem())->readFile($extensionsPath));
    }

    public function testTheLaunchConfigurationsFollowTheStacks(): void
    {
        $configsDirectory    = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $typescriptDirectory = $this->getFixtureCopy(self::TSCONFIG_DIRECTORY);

        $this->runMake(['configs', 'launch'], directory: $configsDirectory);
        $this->runMake(['configs', 'launch'], directory: $typescriptDirectory);

        $configurations = self::readLaunchConfigurations($configsDirectory);

        $this->runMake(['configs', 'launch', '_SERVICE_DIRECTORY=/var/www/html'], directory: $configsDirectory);

        $serviceConfigurations = self::readLaunchConfigurations($configsDirectory);

        self::assertSame(['PHP: listen for Xdebug'], array_column($configurations, 'name'));
        self::assertSame(['${workspaceFolder}' => '${workspaceFolder}'], $configurations[0]['pathMappings'] ?? null);

        self::assertSame(
            [
                '/var/www/html'      => '${workspaceFolder}',
                '${workspaceFolder}' => '${workspaceFolder}',
            ],
            $serviceConfigurations[0]['pathMappings'] ?? null,
        );

        self::assertSame(
            ['Bun: attach', 'Bun: launch current file'],
            array_column(self::readLaunchConfigurations($typescriptDirectory), 'name'),
        );
    }

    public function testAiWritesTheAgentFiles(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $filesystem       = new Filesystem();

        $this->runMake(['configs', 'gitignore'], directory: $configsDirectory);

        $gitignoreWithoutAiSetup = $filesystem->readFile($configsDirectory . '/.gitignore');

        $this->runMake(['configs', 'ai'], directory: $configsDirectory);

        $claudeWithoutMate = $filesystem->readFile($configsDirectory . '/CLAUDE.md');

        $filesystem->dumpFile($configsDirectory . '/vendor/bin/mate', '');
        $filesystem->dumpFile($configsDirectory . '/conf/ai/claude/agents/reviewer.md', '');
        $filesystem->dumpFile($configsDirectory . '/conf/ai/claude/skills/acme-review/SKILL.md', '');

        $this->runMake(['configs', 'ai'], directory: $configsDirectory);

        $gitignoreWithAiSetup = $filesystem->readFile($configsDirectory . '/.gitignore');

        self::assertSame(['make.md'], self::readAgentImports($configsDirectory));
        self::assertSame("@AGENTS.md\n", $claudeWithoutMate);

        self::assertSame(
            AgentInstructionsMaterializer::CLAUDE_START_MARKER . "\n@AGENTS.md\n" . AgentInstructionsMaterializer::CLAUDE_END_MARKER . "\n",
            $filesystem->readFile($configsDirectory . '/CLAUDE.md'),
        );

        self::assertSame('../conf/ai/claude/agents', $filesystem->readlink($configsDirectory . '/.claude/agents'));
        self::assertSame('../conf/ai/claude/settings.json', $filesystem->readlink($configsDirectory . '/.claude/settings.json'));
        self::assertSame('../conf/ai/claude/settings.local.json', $filesystem->readlink($configsDirectory . '/.claude/settings.local.json'));
        self::assertSame('../../conf/ai/claude/skills/acme-review', $filesystem->readlink($configsDirectory . '/.claude/skills/acme-review'));
        self::assertDoesNotMatchRegularExpression('/^\/(?:\.claude|CLAUDE\.md|mate\/AGENT_INSTRUCTIONS\.md)$/m', $gitignoreWithoutAiSetup);
        self::assertMatchesRegularExpression('/^\/\.claude$/m', $gitignoreWithAiSetup);
        self::assertMatchesRegularExpression('/^\/CLAUDE\.md$/m', $gitignoreWithAiSetup);
        self::assertMatchesRegularExpression('/^\/mate\/AGENT_INSTRUCTIONS\.md$/m', $gitignoreWithAiSetup);

        $filesystem->dumpFile($configsDirectory . '/CLAUDE.md', "# Acme\n");

        $this->runMake(['configs'], env: ['BRNSHKR_CONVENTIONS' => '1'], directory: $configsDirectory);

        self::assertSame([
            'conventions/commits.md',
            'conventions/code.md',
            'conventions/docs.md',
            'conventions/rigor.md',
            'make.md',
        ], self::readAgentImports($configsDirectory));

        self::assertSame("# Acme\n", $filesystem->readFile($configsDirectory . '/CLAUDE.md'));
    }

    public function testTheAiSettingsFollowTheTargets(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $settingsPath     = $configsDirectory . '/conf/ai/claude/settings.json';
        $filesystem       = new Filesystem();

        $filesystem->dumpFile($settingsPath, Json::encode([
            'model'       => 'opus',
            'permissions' => [
                'allow' => [
                    'Bash(bun run build:*)',
                    'Bash(make phpstan:*)',
                ],
                'ask' => [
                    'Bash(make pest-update:*)',
                    'Bash(make vitest-update:*)',
                ],
            ],
        ]));

        $this->runMake(['configs'], directory: $configsDirectory);

        $settings            = Json::decode($filesystem->readFile($settingsPath));
        $settingsPermissions = $settings['permissions'] ?? null;
        $defaultPermissions  = Json::decode($filesystem->readFile(__DIR__ . '/../../../conf/claude-settings.dist.json'))['permissions'] ?? null;

        self::assertIsArray($settingsPermissions);
        self::assertIsArray($defaultPermissions);

        $allowedEntries = $settingsPermissions['allow'] ?? null;
        $askedEntries   = $settingsPermissions['ask'] ?? null;

        self::assertIsArray($allowedEntries);
        self::assertIsArray($askedEntries);
        self::assertSame('opus', $settings['model'] ?? null);
        self::assertSame($defaultPermissions['deny'] ?? null, $settingsPermissions['deny'] ?? null);
        self::assertSame('Bash(bun run build:*)', $allowedEntries[0] ?? null);
        self::assertContains('Bash(make pest-update *)', $allowedEntries);
        self::assertNotContains('Bash(make pest-update:*)', [...$allowedEntries, ...$askedEntries]);
        self::assertSame('Bash(make phpstan *)', $allowedEntries[1] ?? null);
        self::assertCount(1, array_keys($allowedEntries, 'Bash(make phpstan *)', true));
        self::assertNotContains('Bash(make phpstan:*)', $allowedEntries);
        self::assertNotContains('Bash(make eslint *)', $allowedEntries);
        self::assertNotContains('Bash(make vitest-update *)', [...$allowedEntries, ...$askedEntries]);
        self::assertNotContains('Bash(make vitest-update:*)', [...$allowedEntries, ...$askedEntries]);
        self::assertContains('Bash(make phpstan-debug *)', $askedEntries);
        self::assertNotContains('Bash(make vitest-coverage *)', $askedEntries);
    }

    public function testAComposerProjectWithoutMarkersGetsTheBlockAheadOfItsOwnLines(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);

        (new Filesystem())->dumpFile($configsDirectory . '/.gitattributes', "*.png binary\n");

        $this->runMake(['configs'], directory: $configsDirectory);

        $gitattributes = (new Filesystem())->readFile($configsDirectory . '/.gitattributes');

        self::assertStringStartsWith("###> brnshkr/config ###\n", $gitattributes);
        self::assertMatchesRegularExpression('/^\/composer\.json\s+-export-ignore$/m', $gitattributes);
        self::assertStringNotContainsString('/LICENSE', $gitattributes);
        self::assertStringNotContainsString('/README.md', $gitattributes);
        self::assertStringEndsWith("###< brnshkr/config ###\n\n*.png binary\n", $gitattributes);
    }

    public function testASymfonyProjectShipsWhatTheFrameworkReads(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $filesystem       = new Filesystem();

        $filesystem->mkdir([
            $configsDirectory . '/config',
            $configsDirectory . '/vendor/symfony/http-kernel',
        ]);

        $filesystem->dumpFile($configsDirectory . '/bin/console', '');
        $this->runMake(['configs'], directory: $configsDirectory);

        $gitattributes = $filesystem->readFile($configsDirectory . '/.gitattributes');

        self::assertMatchesRegularExpression('/^\/bin\/console\s+-export-ignore$/m', $gitattributes);
        self::assertMatchesRegularExpression('/^\/config\/\*\*\s+-export-ignore$/m', $gitattributes);
        self::assertStringNotContainsString('/public', $gitattributes);
    }

    public function testConfigsWritesTheMinimumReleaseAge(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $filesystem       = new Filesystem();

        $filesystem->dumpFile($configsDirectory . '/package.json', '{}');
        $filesystem->dumpFile($configsDirectory . '/.env', "MINIMUM_RELEASE_AGE=\"\"\n");
        $this->runMake(['configs', 'bunfig.toml', 'composer.json'], directory: $configsDirectory);

        $emptyBunfig   = $filesystem->readFile($configsDirectory . '/bunfig.toml');
        $emptyManifest = $filesystem->readFile($configsDirectory . '/composer.json');

        $filesystem->dumpFile($configsDirectory . '/.env', "MINIMUM_RELEASE_AGE=\"1209600\"\n");
        $this->runMake(['configs', 'bunfig.toml', 'composer.json'], directory: $configsDirectory);

        $changedBunfig = $filesystem->readFile($configsDirectory . '/bunfig.toml');

        $filesystem->remove($configsDirectory . '/.env');
        $this->runMake(['configs', 'bunfig.toml', 'composer.json'], directory: $configsDirectory);

        $defaultBunfig = $filesystem->readFile($configsDirectory . '/bunfig.toml');

        $filesystem->remove($configsDirectory . '/bunfig.toml');
        $filesystem->dumpFile($configsDirectory . '/yarn.lock', '');
        $this->runMake(['configs'], directory: $configsDirectory);

        self::assertStringNotContainsString('minimumReleaseAge', $emptyBunfig);
        self::assertStringEndsWith("  \"name\": \"acme/configs\"\n}\n", $emptyManifest);
        self::assertStringContainsString("\nminimumReleaseAge = 1209600\n", $changedBunfig);
        self::assertStringContainsString("\nminimumReleaseAge = 604800\n", $defaultBunfig);
        self::assertFileDoesNotExist($configsDirectory . '/bunfig.toml');
        self::assertFileEquals(self::CONFIGS_DIRECTORY . '/composer.json', $configsDirectory . '/composer.json');
    }

    public function testTheTypescriptProjectFallsBackToAFileWhereLinkingFails(): void
    {
        $typescriptDirectory = $this->getFixtureCopy(self::TSCONFIG_DIRECTORY);

        $this->runMake(['configs'], ['LN' => 'false'], $typescriptDirectory);

        self::assertStringContainsString(
            '"extends": "./conf/tsconfig.app.json"',
            (new Filesystem())->readFile($typescriptDirectory . '/tsconfig.json'),
        );
    }

    public function testConfigsWritesThePrivateHalfOnlyWhenAskedTo(): void
    {
        foreach (['local', 'l'] as $spelling) {
            $configsDirectory = $this->createFixtureCopy(self::CONFIGS_DIRECTORY);

            $this->runMake(['configs', $spelling], directory: $configsDirectory);

            self::assertFileEquals(
                $configsDirectory . '/conf/phpstan.php.example',
                $configsDirectory . '/conf/phpstan.php',
                $spelling,
            );
        }
    }

    public function testConfigsWritesExactlyTheFileItIsNamed(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);

        $this->runMake(['configs', 'phpstan.php'], directory: $configsDirectory);

        self::assertFileEquals(
            $configsDirectory . '/conf/phpstan.php.example',
            $configsDirectory . '/conf/phpstan.php',
        );

        self::assertFileDoesNotExist($configsDirectory . '/conf/phpstan.dist.php');
        self::assertFileDoesNotExist($configsDirectory . '/.gitignore');
    }

    public function testThePrivateHalfIsTheShippedDistWhenTheProjectHasNone(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);

        $this->runMake(['configs', 'local'], directory: $configsDirectory);

        $privateHalf = (new Filesystem())->readFile($configsDirectory . '/conf/php-cs-fixer.php');

        self::assertStringContainsString("/**\n * @internal App\n */\nreturn PhpCsFixer::getConfig();", $privateHalf);
        self::assertFileDoesNotExist($configsDirectory . '/conf/php-cs-fixer.dist.php');
    }

    public function testThePrivateHalfIncludesTheTrackedDistBelowItsTag(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $filesystem       = new Filesystem();

        $filesystem->dumpFile($configsDirectory . '/conf/php-cs-fixer.dist.php', "<?php\n\nreturn [];\n");
        $this->runMake(['configs', 'local'], directory: $configsDirectory);

        self::assertStringContainsString(
            "\$config = include __DIR__ . '/php-cs-fixer.dist.php';\n\n/**\n * @internal App\n */\nreturn \$config;",
            $filesystem->readFile($configsDirectory . '/conf/php-cs-fixer.php'),
        );
    }

    public function testLocalWritesOnlyThePrivateHalves(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $filesystem       = new Filesystem();

        $filesystem->dumpFile($configsDirectory . '/conf/phpstan.dist.php', "<?php\n\n// Acme\nreturn [];\n");
        $this->runMake(['configs', 'local', 'force'], directory: $configsDirectory);

        self::assertSame("<?php\n\n// Acme\nreturn [];\n", $filesystem->readFile($configsDirectory . '/conf/phpstan.dist.php'));
        self::assertFileDoesNotExist($configsDirectory . '/.gitignore');
    }

    public function testAPrivateHalfThatCannotIncludeIsACopy(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);

        (new Filesystem())->dumpFile($configsDirectory . '/conf/phpunit.dist.xml', '<phpunit bootstrap="../tests/bootstrap.php"/>');
        $this->runMake(['configs', 'local'], directory: $configsDirectory);

        self::assertFileEquals(
            $configsDirectory . '/conf/phpunit.dist.xml',
            $configsDirectory . '/conf/phpunit.xml',
        );
    }

    public function testTheTestRunnerConfigIsWrittenForTheProjectLayout(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $layoutDirectory  = $this->getFixtureCopy(self::LAYOUT_DIRECTORY);

        $this->runMake(['configs', 'phpunit.dist.xml'], directory: $configsDirectory);
        $this->runMake(['configs', 'phpunit.dist.xml'], self::MOVED_DIRECTORIES, $layoutDirectory);

        self::assertFileEquals(
            self::PROJECT_DIRECTORY . '/conf/phpunit.dist.xml',
            $configsDirectory . '/conf/phpunit.dist.xml',
        );

        self::assertSame(
            [
                '../../lib/phpunit/phpunit/phpunit.xsd',
                '../../lib/autoload.php',
                '../../var/cache/phpunit.cache',
                '../../tests',
                '../../lib/brnshkr/config/src/php/Testing',
                '../../src',
            ],
            self::getRelativePaths($layoutDirectory . '/tools/conf/phpunit.dist.xml'),
        );
    }

    public function testAProjectTemplateIsCopiedUnchanged(): void
    {
        $layoutDirectory = $this->getFixtureCopy(self::LAYOUT_DIRECTORY);
        $templatePath    = $layoutDirectory . '/tools/conf/phpunit.dist.xml.example';

        (new Filesystem())->dumpFile($templatePath, '<phpunit bootstrap="../../lib/autoload.php"/>');

        $this->runMake(['configs', 'phpunit.dist.xml'], self::MOVED_DIRECTORIES, $layoutDirectory);

        self::assertFileEquals($templatePath, $layoutDirectory . '/tools/conf/phpunit.dist.xml');
    }

    public function testTheShippedTestRunnerConfigRunsFromTheCacheWhenTheProjectKeepsNone(): void
    {
        $layoutDirectory = $this->getFixtureCopy(self::LAYOUT_DIRECTORY);

        (new Filesystem())->copy(
            self::PROJECT_DIRECTORY . '/conf/phpunit.dist.xml',
            $layoutDirectory . '/lib/' . self::getPackageFullName() . '/conf/phpunit.dist.xml',
        );

        $result = $this->runMake(['phpunit', 'PHP_UNIT=echo'], self::MOVED_DIRECTORIES, $layoutDirectory);

        self::assertMatchesRegularExpression('/--configuration \S+\/var\/cache\/phpunit\.cache\/phpunit\.dist\.xml /', $result);

        self::assertSame(
            [
                '../../../lib/phpunit/phpunit/phpunit.xsd',
                '../../../lib/autoload.php',
                '../../../var/cache/phpunit.cache',
                '../../../tests',
                '../../../lib/brnshkr/config/src/php/Testing',
                '../../../src',
            ],
            self::getRelativePaths($layoutDirectory . '/var/cache/phpunit.cache/phpunit.dist.xml'),
        );
    }

    public function testNothingIsWrittenIntoAnInstallationOfThisPackage(): void
    {
        $vendorDirectory = $this->getFixtureCopy(self::VENDOR_DIRECTORY);

        $this->runMake(['configs', 'local'], directory: $vendorDirectory);

        self::assertFileExists($vendorDirectory . '/conf/phpstan.php');
        self::assertFileDoesNotExist($vendorDirectory . '/vendor/' . self::getPackageFullName() . '/conf/phpstan.php');
    }

    public function testThePackageFallbackReadsTheTrackedHalfOnly(): void
    {
        $vendorDirectory = $this->getFixtureCopy(self::VENDOR_DIRECTORY);

        (new Filesystem())->touch($vendorDirectory . '/vendor/' . self::getPackageFullName() . '/conf/phpstan.php');

        $resolved = $this->runMake(['help', 'resolve', 'vv'], ['VALUE_WIDTH' => '200'], $vendorDirectory);

        self::assertMatchesRegularExpression(self::getInstalledPhpStanConfigPattern(), $resolved);
    }

    public function testThePackageFallbackFindsAConfigWithoutExtension(): void
    {
        $resolved = $this->runMake(['help', 'resolve', 'vv'], ['VALUE_WIDTH' => '200'], self::VENDOR_DIRECTORY);

        $shippedConfigPattern = sprintf(
            '/SHELLCHECK_CONFIG\s+\?=\s+\S+vendor\/%s\/conf\/shellcheckrc\.dist/',
            Str::quoteRegex(self::getPackageFullName()),
        );

        self::assertMatchesRegularExpression($shippedConfigPattern, $resolved);
    }

    public function testTheConfigAToolReadsIsTheFirstOneThatIsThere(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $resolve          = ['help', 'resolve', 'vv'];

        $this->runMake(['configs'], directory: $configsDirectory);

        $dist = $this->runMake($resolve, ['VALUE_WIDTH' => '200'], $configsDirectory);

        $this->runMake(['configs', 'local'], directory: $configsDirectory);

        $local = $this->runMake($resolve, ['VALUE_WIDTH' => '200'], $configsDirectory);

        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.dist\.php/', $dist);
        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.php/', $local);

        $pinned = $this->runMake($resolve, ['VALUE_WIDTH' => '200', 'CONFIG' => 'dist'], $configsDirectory);

        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.dist\.php/', $pinned);
    }

    public function testAStageReadsItsOwnConfigFirst(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $resolve          = ['help', 'resolve', 'vv', 'VALUE_WIDTH=200'];

        (new Filesystem())->touch([
            $configsDirectory . '/.env.prod',
            $configsDirectory . '/conf/phpstan.dist.php',
            $configsDirectory . '/conf/phpstan.php',
            $configsDirectory . '/conf/phpstan.prod.dist.php',
        ]);

        $development = $this->runMake($resolve, directory: $configsDirectory);
        $production  = $this->runMake([...$resolve, 'APP_ENV=prod'], directory: $configsDirectory);
        $local       = $this->runMake([...$resolve, 'APP_ENV=prod', 'CONFIG=local'], directory: $configsDirectory);
        $dist        = $this->runMake([...$resolve, 'APP_ENV=prod', 'CONFIG=dist'], directory: $configsDirectory);

        $this->runMake(['configs', 'gitignore'], directory: $configsDirectory);

        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.php/', $development);
        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.prod\.dist\.php/', $production);
        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.php/', $local);
        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S+conf\/phpstan\.prod\.dist\.php/', $dist);

        self::assertStringContainsString(
            "/conf/phpstan.dev.php\n/conf/phpstan.php\n/conf/phpstan.prod.php\n",
            (new Filesystem())->readFile($configsDirectory . '/.gitignore'),
        );
    }

    public function testTheLocalEnvironmentFilesAreIgnoredOnceAnEnvironmentFileExists(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $filesystem       = new Filesystem();

        $this->runMake(['configs', 'gitignore'], directory: $configsDirectory);

        $withoutEnvironmentFiles = $filesystem->readFile($configsDirectory . '/.gitignore');

        $filesystem->touch($configsDirectory . '/.env.test');
        $this->runMake(['configs', 'gitignore'], directory: $configsDirectory);

        $withEnvironmentFiles = $filesystem->readFile($configsDirectory . '/.gitignore');

        $filesystem->dumpFile($configsDirectory . '/conf/.env', '');
        $this->runMake(['configs', 'gitignore', 'DOTENV=conf/.env'], directory: $configsDirectory);

        self::assertStringNotContainsString('/.env', $withoutEnvironmentFiles);
        self::assertStringContainsString("/.env.*.local\n/.env.local\n/.env.local.php\n", $withEnvironmentFiles);
        self::assertStringContainsString("/conf/.env.*.local\n/conf/.env.local\n/conf/.env.local.php\n", $filesystem->readFile($configsDirectory . '/.gitignore'));
    }

    public function testConfigsWritesWhenThereIsNoRepositoryToAsk(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);

        $result = $this->runMake(
            ['configs'],
            ['GIT_DIR' => '/nonexistent'],
            directory: $configsDirectory,
        );

        self::assertStringContainsString('Created', $result);
    }

    public function testConfigsFailsWhenItCannotWrite(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);

        $result = $this->runMake(
            ['configs', '_CONFIGS=/proc/brnshkr/phpstan.php'],
            directory: $configsDirectory,
            doExpectFailure: true,
        );

        self::assertStringContainsString('Error 69', $result);
        self::assertStringNotContainsString('Created `/proc', $result);
    }

    public function testAMistypedConfigNameIsScoredTheSameWay(): void
    {
        $configsDirectory = $this->getFixtureCopy(self::CONFIGS_DIRECTORY);
        $result           = $this->runMake(['configs', 'phpstna'], directory: $configsDirectory, doExpectFailure: true);

        self::assertStringContainsString('Unknown config `phpstna`', $result);
        self::assertStringContainsString('Did you mean `phpstan', $result);
    }

    public function testAPrintTargetThatNeedsAFileSaysSoItself(): void
    {
        $eslint    = $this->runMake(['eslint-print'], directory: self::PROJECT_DIRECTORY, doExpectFailure: true);
        $stylelint = $this->runMake(['stylelint-print'], directory: self::PROJECT_DIRECTORY, doExpectFailure: true);

        self::assertStringContainsString('`eslint-print` needs a file. Pass one as an argument.', $eslint);
        self::assertStringContainsString('`stylelint-print` needs a file. Pass one as an argument.', $stylelint);
    }

    public function testALoggedPathLinksRelativeToTheProject(): void
    {
        $configsDirectory = self::getRealPath($this->getFixtureCopy(self::CONFIGS_DIRECTORY));

        $result = $this->runMake(['configs'], [
            'EDITOR_URL' => 'acme://open/{cwd}/{file}#{line}',
            ...self::COLORED_ENV,
        ], directory: $configsDirectory);

        self::assertStringContainsString('acme://open/' . $configsDirectory . '/.gitignore#', $result);
        self::assertStringNotContainsString($configsDirectory . '/' . $configsDirectory, $result);
    }

    public function testAConfigIsReadFromTheInstalledPackageWhenTheProjectKeepsNone(): void
    {
        $resolved = $this->runMake(
            ['help', 'resolve', 'vv'],
            ['VALUE_WIDTH' => '200'],
            self::VENDOR_DIRECTORY,
        );

        self::assertMatchesRegularExpression(self::getInstalledPhpStanConfigPattern(), $resolved);
    }

    public function testTheSearchTakesTheMostSpecificDirectoryThatHasAConfig(): void
    {
        $resolved = $this->runMake(
            ['help', 'resolve', 'vv'],
            ['VALUE_WIDTH' => '200'],
            self::SEARCH_DIRECTORY,
        );

        $expected = [
            'PHP_STAN_CONFIG'     => '\.local\/conf\/php\/phpstan\.php',
            'RECTOR_CONFIG'       => '\.local\/rector\.php',
            'PHP_CS_FIXER_CONFIG' => 'conf\/php\/php-cs-fixer\.php',
        ];

        foreach ($expected as $variable => $path) {
            self::assertMatchesRegularExpression(
                '/' . $variable . '\s+\?=\s+\S+' . $path . '/',
                $resolved,
                $variable,
            );
        }
    }

    public function testTheSearchFollowsTheConfiguredDirectories(): void
    {
        $directories = [
            'CACHE_DIR'  => 'acme-cache',
            'CONFIG_DIR' => 'tools',
            'LOCAL_DIR'  => './private',
        ];

        $resolved = $this->runMake(
            ['help', 'resolve', 'vv'],
            [...$directories, 'VALUE_WIDTH' => '200'],
            self::SEARCH_DIRECTORY,
        );

        $exported = $this->runMake(['help', 'env'], $directories, self::SEARCH_DIRECTORY);

        self::assertMatchesRegularExpression('/PHP_STAN_CONFIG\s+\?=\s+\S*(?<!\.local)\/tools\/phpstan\.php/', $resolved);
        self::assertMatchesRegularExpression('/RECTOR_CONFIG\s+\?=\s+\S*\/private\/rector\.php/', $resolved);
        self::assertMatchesRegularExpression('/^[\t ]+BRNSHKR_CONFIG_DIR[\t ]+tools$/m', $exported);
        self::assertMatchesRegularExpression('/^[\t ]+BRNSHKR_CACHE_DIR[\t ]+acme-cache$/m', $exported);
        self::assertMatchesRegularExpression('/^[\t ]+BRNSHKR_LOCAL_DIR[\t ]+private$/m', $exported);
    }

    public function testTheEditorSettingsFollowTheConfiguredDirectories(): void
    {
        $composerDirectory = $this->getFixtureCopy(self::COMPOSER_DIRECTORY);

        $this->runMake(['configs', 'vscode-settings'], ['CACHE_DIR' => 'acme-cache'], $composerDirectory);

        $settings = (new Filesystem())->readFile($composerDirectory . '/.vscode/settings.json');

        self::assertStringContainsString('"phpstan.binPath": "./tools/bin/phpstan"', $settings);
        self::assertStringContainsString('"**/acme-cache/**": true,', $settings);
        self::assertStringContainsString('"**/lib/**": true,', $settings);
        self::assertStringNotContainsString('"**/.cache/**"', $settings);
        self::assertStringNotContainsString('"**/vendor/**"', $settings);
    }

    public function testAnExampleComesFromTheOtherInstallationWhenThisOneHasNone(): void
    {
        $fallbackDirectory = $this->getFixtureCopy(self::FALLBACK_DIRECTORY);
        $result            = $this->runMake(['configs', 'tools'], directory: $fallbackDirectory);

        self::assertStringContainsString('Created', $result);
        self::assertFileExists($fallbackDirectory . '/conf/phpstan.dist.php');
    }

    /**
     * @param self::MODE_* $mode
     */
    #[DataProvider('provideContainerModeCases')]
    public function testConfigsWritesTheSameFilesAsANativeRun(string $mode): void
    {
        $this->assertWritesTheSameFilesAsANativeRun($mode, self::CONFIGS_DIRECTORY, ['configs', 'local']);
    }

    /**
     * @param self::MODE_* $mode
     */
    #[DataProvider('provideContainerModeCases')]
    public function testTheTypescriptProjectIsLinkedTheSameAsANativeRun(string $mode): void
    {
        $this->assertWritesTheSameFilesAsANativeRun($mode, self::TSCONFIG_DIRECTORY, ['configs']);
    }

    /**
     * @return iterable<string, array{self::MODE_*}>
     */
    public static function provideContainerModeCases(): iterable
    {
        foreach (self::CONTAINER_MODES as $mode) {
            yield $mode => [$mode];
        }
    }

    /**
     * @param self::MODE_* $mode
     * @param list<string> $makeArguments
     */
    private function assertWritesTheSameFilesAsANativeRun(
        string $mode,
        string $fixtureDirectory,
        array $makeArguments,
    ): void {
        $nativeOutput = $this->runMakeIn(self::MODE_NATIVE, $makeArguments, fixtureDirectory: $fixtureDirectory);
        $nativeFiles  = self::describeFiles($fixtureDirectory);

        $this->removeWhatTheContainerRunsWrote();

        $modeOutput = $this->runMakeIn($mode, $makeArguments, fixtureDirectory: $fixtureDirectory);

        self::assertSame($nativeFiles, self::describeFiles($fixtureDirectory));
        self::assertSame($nativeOutput, $modeOutput);
    }

    /**
     * @return list<string>
     */
    private static function describeFiles(string $fixtureDirectory): array
    {
        $descriptions = [];
        $filesystem   = new Filesystem();

        $finder = (new Finder())
            ->in($fixtureDirectory)
            ->files()
            ->ignoreDotFiles(false)
            ->ignoreVCS(false)
            ->sortByName()
        ;

        foreach ($finder as $entry) {
            $entryPath  = $entry->getPathname();
            $linkTarget = $filesystem->readlink($entryPath);

            if ($linkTarget !== null) {
                $descriptions[] = $entry->getRelativePathname() . ': link to ' . $linkTarget;

                continue;
            }

            if (!is_readable($entryPath)) {
                self::fail(sprintf('`%s` was written but cannot be read.', $entry->getRelativePathname()));
            }

            $descriptions[] = $entry->getRelativePathname() . ': ' . md5_file($entryPath);
        }

        return $descriptions;
    }

    private static function getInstalledPhpStanConfigPattern(): string
    {
        return sprintf(
            '/PHP_STAN_CONFIG\s+\?=\s+\S+vendor\/%s\/conf\/phpstan\.dist\.php/',
            Str::quoteRegex(self::getPackageFullName()),
        );
    }

    /**
     * @return list<array<array-key, mixed>>
     */
    private static function readLaunchConfigurations(string $directory): array
    {
        $launch = Json::decode(Str::replaceMatches(
            (new Filesystem())->readFile($directory . '/.vscode/launch.json'),
            '/^ *\/\/[^\n]*$/m',
            static fn (): string => '',
        ));

        self::assertIsArray($launch['configurations'] ?? null);
        self::assertContainsOnlyArray($launch['configurations']);

        return array_values($launch['configurations']);
    }

    /**
     * @return list<string>
     */
    private static function readAgentImports(string $directory): array
    {
        return array_column(
            Str::matchAll((new Filesystem())->readFile($directory . '/AGENTS.md'), '/^@.*\/ai\/(?<path>\S+) {2}$/m'),
            'path',
        );
    }

    /**
     * @return list<string>
     */
    private static function getRelativePaths(string $configPath): array
    {
        return array_column(Str::matchAll((new Filesystem())->readFile($configPath), '/[">](?<path>\.\.\/[^"<]*)/'), 'path');
    }
}
