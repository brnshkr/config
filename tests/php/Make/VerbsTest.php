<?php

declare(strict_types=1);

namespace Brnshkr\Config\Tests\Make;

use Brnshkr\Config\Str;
use Brnshkr\Config\Tests\Make\Trait\MakeTrait;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Spatie\Snapshots\MatchesSnapshots;
use Symfony\Component\Filesystem\Filesystem;

/**
 * @internal
 */
#[CoversNothing]
final class VerbsTest extends TestCase
{
    use MakeTrait;
    use MatchesSnapshots;

    public function testFixWritesCheckOnlyReadsAndTestOnlyTests(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';
        $fix       = $this->runMake(['fix'], directory: $directory);
        $check     = $this->runMake(['check'], directory: $directory);
        $test      = $this->runMake(['test'], directory: $directory);
        $covered   = $this->runMake(['test', 'TEST_COVERAGE=on'], directory: $directory, doExpectFailure: true);

        self::assertStringContainsString('php-cs-fixer fix', $fix);
        self::assertStringNotContainsString('--dry-run', $fix);
        self::assertStringContainsString('phpstan analyze', $fix);
        self::assertStringContainsString('--fix', $fix);
        self::assertStringNotContainsString('phpunit', $fix);
        self::assertStringContainsString('--dry-run', $check);
        self::assertStringContainsString('phpstan analyze', $check);
        self::assertStringNotContainsString('--fix', $check);
        self::assertStringNotContainsString('phpunit', $check);
        self::assertStringContainsString('Running `phpunit`', $test);
        self::assertStringNotContainsString('phpunit-coverage', $test);
        self::assertStringNotContainsString('php-cs-fixer', $test);
        self::assertStringNotContainsString('phpstan', $test);
        self::assertStringContainsString('Running `phpunit-coverage`', $covered);
        self::assertStringContainsString('--coverage-html', $covered);
    }

    public function testAProjectAddsItsOwnFixerAnalyzerGroupAndTest(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Extras';

        self::assertStringContainsString('own analyzer', $this->runMake(['check'], directory: $directory));
        self::assertStringContainsString('own fixer', $this->runMake(['fix'], directory: $directory));
        self::assertStringContainsString('own group', $this->runMake(['group'], directory: $directory));
        self::assertStringContainsString('own test', $this->runMake(['test'], directory: $directory));
    }

    public function testCiRunsItsTargetsInTheOrderTheyAreListed(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';
        $default   = $this->runMake(['ci'], directory: $directory);
        $checking  = $this->runMake(['ci'], ['CI_TARGETS' => 'check test'], $directory);

        self::assertMatchesRegularExpression('/php-cs-fixer fix [^\n]* -v\n.*--dry-run\n.*phpstan analyze.*phpunit/s', $default);
        self::assertMatchesRegularExpression('/--dry-run\n(?:.*\n)*?.*phpstan analyze.*\n(?:.*\n)*?.*phpunit/', $checking);
        self::assertStringNotContainsString(" -v\n", $checking);
    }

    public function testFixRunsRectorThenPhpstanThenPhpCsFixerEvenInParallel(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';

        foreach ([[], ['-j4']] as $flags) {
            $fix = $this->runMake([...$flags, 'fix'], directory: $directory);

            self::assertMatchesRegularExpression('/rector done\n(?:.*\n)*phpstan analyze [^\n]*--fix\n(?:.*\n)*php-cs-fixer fix/', $fix);
            self::assertStringNotContainsString('warning', $fix);
        }
    }

    public function testSnapshotsAreUpdatedThroughTheRunnersOwnMechanism(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';
        $phpunit   = $this->runMake(['phpunit-update'], directory: $directory);
        $pest      = $this->runMake(['phpunit-update'], ['PHP_UNIT' => 'echo pest'], $directory);

        self::assertStringContainsString('update-snapshots --configuration', $phpunit);
        self::assertStringContainsString('--do-not-fail-on-incomplete', $phpunit);
        self::assertStringNotContainsString('-d --update-snapshots', $phpunit);
        self::assertStringContainsString('--update-snapshots --do-not-fail-on-incomplete', $pest);
    }

    public function testAVerbAnnouncesEachTargetItRunsAndNothingElseDoes(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';
        $check     = $this->runMake(['check'], directory: $directory);
        $fix       = $this->runMake(['fix'], directory: $directory);
        $ci        = $this->runMake(['ci'], directory: $directory);
        $single    = $this->runMake(['rector-dry-run'], directory: $directory);
        $aggregate = $this->runMake(['ci', 'CI_TARGETS=aggregate'], directory: $directory);

        self::assertStringContainsString("[acme/verbs] Running `rector-dry-run`\nrector process", $check);
        self::assertStringContainsString("[acme/verbs] Running `phpstan-dry-run`\nphpstan analyze", $check);
        self::assertStringNotContainsString("Running `rector`\n", $check);
        self::assertStringContainsString("[acme/verbs] Running `rector`\nrector process", $fix);
        self::assertStringNotContainsString('Running `_', $fix);
        self::assertStringContainsString("[acme/verbs] Running `check`\n", $ci);
        self::assertStringContainsString("[acme/verbs] Running `test`\n", $ci);
        self::assertStringNotContainsString('Running', $single);
        self::assertStringContainsString("[acme/verbs] Running `aggregate`\nphpstan analyze", $aggregate);
        self::assertStringNotContainsString('Running `phpstan`', $aggregate);
        self::assertStringNotContainsString('Running `rector-dry-run`', $aggregate);
    }

    public function testAVerbRunsItsTargetsInParallelUnderJobs(): void
    {
        $directory       = __DIR__ . '/../Fixtures/Make/Verbs';
        $stagedDirectory = $this->getFixtureCopy($directory);
        $filesystem      = new Filesystem();

        $filesystem->dumpFile($stagedDirectory . '/.env', "APP_ENV=dev\n");
        $filesystem->dumpFile($stagedDirectory . '/.env.production', '');

        $check = $this->runMake(['-j2', 'check'], directory: $directory);
        $test  = $this->runMake(['-j2', 'test'], directory: $directory);
        $stage = $this->runMake(['-j2', 'production-check'], directory: $stagedDirectory);

        self::assertStringNotContainsString('jobserver unavailable', $check);
        self::assertStringNotContainsString('jobserver unavailable', $test);
        self::assertStringNotContainsString('jobserver unavailable', $stage);
    }

    public function testADryRunAddsNoSummaryRow(): void
    {
        $directory   = $this->getFixtureCopy(__DIR__ . '/../Fixtures/Make/Verbs');
        $summaryPath = $directory . '/summary.md';

        $this->runMake(['-n', 'check', 'CI_SUMMARY_FILE=' . $summaryPath], directory: $directory);

        self::assertFileDoesNotExist($summaryPath);

        $this->runMake(['check', 'CI_SUMMARY_FILE=' . $summaryPath], directory: $directory);

        self::assertStringContainsString('| `phpstan-dry-run` | ✅ |', (new Filesystem())->readFile($summaryPath));
    }

    public function testAnAnnouncementCanBeRewordedOrSilenced(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';
        $reworded  = $this->runMake(['check'], ['ANNOUNCEMENT' => '>>> %s'], $directory);
        $silenced  = $this->runMake(['check'], ['ANNOUNCEMENT' => ''], $directory);

        self::assertStringContainsString("[acme/verbs] >>> phpstan-dry-run\n", $reworded);
        self::assertStringNotContainsString('[acme/verbs]', $silenced);
    }

    public function testAVerbAndCiRunEveryToolPastAFailureWhileAFixChainStops(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Verbs';
        $check     = $this->runMake(['check'], ['PHP_CS_FIXER' => 'false'], $directory, doExpectFailure: true);
        $ci        = $this->runMake(['ci'], ['PHP_CS_FIXER' => 'false'], $directory, doExpectFailure: true);
        $fix       = $this->runMake(['fix'], ['RECTOR' => 'false'], $directory, doExpectFailure: true);

        self::assertStringContainsString('phpstan done', $check);
        self::assertStringContainsString('phpstan done', $ci);
        self::assertStringContainsString('Running `test`', $ci);
        self::assertStringNotContainsString('php-cs-fixer fix', $fix);
    }

    public function testAVerbAddsARowPerTargetToTheCiSummary(): void
    {
        $directory   = $this->getFixtureCopy(__DIR__ . '/../Fixtures/Make/Verbs');
        $summaryPath = $directory . '/summary.md';

        $this->runMake(
            ['check'],
            [
                'CI_JOB_ID'         => '2',
                'CI_SUMMARY_FILE'   => $summaryPath,
                'GITHUB_REPOSITORY' => 'acme/verbs',
                'GITHUB_RUN_ID'     => '1',
                'GITHUB_SERVER_URL' => 'https://github.com',
                'PHP_CS_FIXER'      => 'false',
            ],
            $directory,
            doExpectFailure: true,
        );

        $this->runMake(['test'], ['CI_SUMMARY_FILE' => $summaryPath], $directory);

        $this->assertMatchesSnapshot(Str::replaceMatches(
            (new Filesystem())->readFile($summaryPath),
            '/\| \d+s \|/',
            static fn (): string => '| <seconds>s |',
        ));
    }

    #[Group('make4')]
    public function testAParallelCheckPrintsEachToolWhole(): void
    {
        $check = $this->runMake(['-j4', 'check'], directory: __DIR__ . '/../Fixtures/Make/Verbs');

        self::assertMatchesRegularExpression(
            '/Running `php-cs-fixer-dry-run`\nphp-cs-fixer fix [^\n]*--dry-run\nphp-cs-fixer done/',
            $check,
        );

        self::assertMatchesRegularExpression(
            '/Running `rector-dry-run`\nrector process [^\n]*--dry-run\nrector done/',
            $check,
        );

        self::assertMatchesRegularExpression('/Running `phpstan-dry-run`\nphpstan analyze [^\n]*\nphpstan done/', $check);
    }

    public function testFindingsAreCountedByTheIdentifierTheyCarry(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Group';
        $pairs     = $this->runMake(['group-pairs'], directory: $directory);
        $lists     = $this->runMake(['group-lists'], directory: $directory);

        self::assertStringContainsString('2  acme.first   First finding.', $pairs);
        self::assertStringContainsString('1  acme.second  Second finding.', $pairs);
        self::assertStringContainsString('2  acme_second', $lists);
        self::assertStringNotContainsString('acme_second ', $lists);
    }

    public function testAListedRunPrintsOneRowPerFindingAndPerFixedFile(): void
    {
        $directory  = __DIR__ . '/../Fixtures/Make/Group';
        $pairs      = $this->runMake(['group-pairs', '_GROUP_FORMAT=tsv'], directory: $directory, doExpectFailure: true);
        $text       = $this->runMake(['group-text', '_GROUP_FORMAT=tsv'], directory: $directory, doExpectFailure: true);
        $diffs      = $this->runMake(['group-diffs', '_GROUP_FORMAT=tsv'], directory: $directory, doExpectFailure: true);
        $crash      = $this->runMake(['group-crash', '_GROUP_FORMAT=tsv'], directory: $directory, doExpectFailure: true);
        $parseError = $this->runMake(['group-parse-error', '_GROUP_FORMAT=tsv'], directory: $directory, doExpectFailure: true);

        self::assertStringContainsString("a.php\t\tSecond finding.\t\tacme.second\n", $pairs);
        self::assertStringContainsString("a.ts\t3\tParsing error: Unexpected token.\t\tnone\n", $parseError);
        self::assertStringContainsString("src/b.ts\t12\tObject is of type 'unknown'.\t\tTS2571\n", $text);
        self::assertStringContainsString("a.php\t\t\t--- a.php\\n+++ a.php\\n-\\t\$x = \\\"a\\\";\\n+\\t\$x = 'a';\\n\tacme_first, acme_second\n", $diffs);
        self::assertStringContainsString('crashed', $crash);
        self::assertSame('', $this->runMake(['group-clean', '_GROUP_FORMAT=tsv'], directory: $directory));
    }

    public function testFindingsAreCountedByTheCodeACompilerPrints(): void
    {
        $text = $this->runMake(['group-text'], directory: __DIR__ . '/../Fixtures/Make/Group');

        self::assertStringContainsString('2  TS2345 ', $text);
        self::assertStringContainsString('1  TS2571 ', $text);
        self::assertStringContainsString('1  line-length  Line length', $text);
        self::assertStringContainsString('Argument of type \'string\'', $text);
    }

    public function testVerbosityListsWhereEachFindingOccurs(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Group';
        $text      = $this->runMake(['group-text'], ['V' => '1'], $directory);
        $pairs     = $this->runMake(['group-pairs'], ['V' => '1'], $directory);
        $lists     = $this->runMake(['group-lists'], ['V' => '1'], $directory);

        self::assertStringContainsString("'number'.\n   ./src/a.ts:3\n   ./src/b.ts:9\n", $text);
        self::assertStringContainsString("First finding.\n   ./a.php\n   ./b.php\n", $pairs);
        self::assertStringContainsString("acme_second\n   ./a.php\n   ./b.php\n", $lists);
    }

    public function testAFindingLinksItsFirstOccurrence(): void
    {
        $text = $this->runMake(
            ['group-text'],
            [
                'EDITOR_URL'  => 'editor://{file}:{line}',
                'FORCE_COLOR' => '1',
                'NO_COLOR'    => '',
            ],
            __DIR__ . '/../Fixtures/Make/Group',
        );

        self::assertStringContainsString("\033]8;;editor://src/a.ts:3\033\\TS2345", $text);
    }

    public function testAFindingFromAServiceShowsAndLinksItsProjectPath(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Group';
        $verbose   = $this->runMake(['group-service'], ['V' => '1'], $directory);

        $linked = $this->runMake(
            ['group-service'],
            [
                'EDITOR_URL'  => 'editor://{file}:{line}',
                'FORCE_COLOR' => '1',
                'NO_COLOR'    => '',
            ],
            $directory,
        );

        self::assertStringContainsString("Only finding.\n   ./src/a.php:3\n", $verbose);
        self::assertStringContainsString("\033]8;;editor://src/a.php:3\033\\acme.only", $linked);
    }

    public function testAMessageIsCutToTheTerminalWidthUnlessVerbose(): void
    {
        $cut     = $this->runMake(['group-text', 'COLUMNS=60'], directory: __DIR__ . '/../Fixtures/Make/Group');
        $verbose = $this->runMake(['group-text', 'COLUMNS=60', 'V=1'], directory: __DIR__ . '/../Fixtures/Make/Group');

        self::assertStringContainsString("2  TS2345       Argument of type 'string' is not assignable…\n", $cut);
        self::assertStringContainsString("Argument of type 'string' is not assignable to parameter of type 'number'.\n", $verbose);
    }

    public function testSuppressedFindingsAreNotCounted(): void
    {
        $eslint = $this->runMake(['group-eslint'], directory: __DIR__ . '/../Fixtures/Make/Group');

        self::assertStringContainsString('2  acme/real  Real finding.', $eslint);
        self::assertStringNotContainsString('acme/suppressed', $eslint);
    }

    public function testAFindingWithoutARuleIsCountedAsNone(): void
    {
        $parseError = $this->runMake(['group-parse-error'], directory: __DIR__ . '/../Fixtures/Make/Group');

        self::assertStringContainsString("1  none       Parsing error: Unexpected token.\n", $parseError);
        self::assertStringContainsString("✘ 2 findings\n", $parseError);
    }

    public function testAMessageContainingBracesKeepsItsText(): void
    {
        $braces = $this->runMake(['group-braces'], directory: __DIR__ . '/../Fixtures/Make/Group');

        self::assertStringContainsString('2  acme.shape  Offset \'x\' does not exist on array{a: int}.', $braces);
        self::assertStringContainsString("✘ 2 findings\n", $braces);
    }

    public function testAToolSaysHowManyFindingsItHasOrThatItHasNone(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Group';

        self::assertStringContainsString("✘ 3 findings\n", $this->runMake(['group-pairs'], directory: $directory));
        self::assertStringContainsString("✘ 1 finding\n", $this->runMake(['group-single'], directory: $directory));
        self::assertStringContainsString("✔ No findings\n", $this->runMake(['group-clean'], directory: $directory));

        self::assertStringContainsString(
            "9  acme.frequent  Frequent finding.\n1  acme.rare      Rare finding.\n✘ 10 findings\n",
            $this->runMake(['group-wide'], directory: $directory),
        );
    }

    public function testAGroupIsLabeledOnlyWhenAVerbRunsIt(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Group';
        $verb      = $this->runMake(['groups'], directory: $directory);
        $silenced  = $this->runMake(['groups'], ['ANNOUNCEMENT' => ''], $directory);

        self::assertStringContainsString("[Group] Running `group-pairs`\n  2  acme.first", $verb);
        self::assertStringNotContainsString('Running…', $verb);
        self::assertStringNotContainsString('[Group]', $silenced);
    }

    #[Group('make4')]
    public function testParallelGroupsPrintEachReportWhole(): void
    {
        $output = $this->runMake(['-j2', 'groups'], directory: __DIR__ . '/../Fixtures/Make/Group');

        self::assertStringContainsString(
            "[Group] Running `group-single`\n  1  acme.only  Only finding.\n  ✘ 1 finding\n",
            $output,
        );

        self::assertStringNotContainsString('Running…', $output);

        self::assertStringContainsString(
            "[Group] Running `group-pairs`\n  2  acme.first   First finding.\n"
            . "  1  acme.second  Second finding.\n  ✘ 3 findings\n",
            $output,
        );
    }

    public function testOnlyAToolThatReportedNothingFailsTheTarget(): void
    {
        $directory = __DIR__ . '/../Fixtures/Make/Group';
        $failing   = $this->runMake(['group-failing'], directory: $directory);
        $crashed   = $this->runMake(['group-crash'], directory: $directory, doExpectFailure: true);

        self::assertStringContainsString("✘ 3 findings\n", $failing);
        self::assertStringNotContainsString('No findings', $crashed);
    }
}
