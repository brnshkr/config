<?php

declare(strict_types=1);

namespace Brnshkr\Config;

use Closure;
use RuntimeException;

use function file_get_contents;
use function file_put_contents;
use function is_dir;
use function is_file;
use function is_readable;
use function is_writable;
use function mkdir;
use function restore_error_handler;
use function set_error_handler;
use function sprintf;

use const FILE_APPEND;
use const LOCK_EX;

/**
 * @internal
 */
final readonly class File
{
    private function __construct() {}

    public static function read(string $filePath): ?string
    {
        if (!is_file($filePath) || !is_readable($filePath)) {
            return null;
        }

        [$fileContents] = self::runWithWarningHandler(
            // @phpstan-ignore symplify.forbiddenFuncCall (Avoid using Filesystem::readFile since the symfony/filesystem bundled with composer lacks it)
            static fn (): false|string => file_get_contents($filePath),
        );

        return $fileContents === false ? null : $fileContents;
    }

    /**
     * @throws RuntimeException
     */
    public static function write(string $filePath, string $contents): void
    {
        self::writeWithFlags($filePath, $contents, LOCK_EX);
    }

    /**
     * @throws RuntimeException
     */
    public static function append(string $filePath, string $contents): void
    {
        self::writeWithFlags($filePath, $contents, FILE_APPEND | LOCK_EX);
    }

    /**
     * @throws RuntimeException
     */
    private static function writeWithFlags(string $filePath, string $contents, int $flags): void
    {
        if (!self::isWritable($filePath)) {
            throw self::createWriteException($filePath, null);
        }

        $directoryPath = Str::beforeLast($filePath, '/');

        [$isWritten, $warningMessage] = self::runWithWarningHandler(
            // @phpstan-ignore symplify.forbiddenFuncCall (Avoid using symfony/filesystem since this class is shared by all modules and not all of them rely on it)
            static fn (): bool => ($directoryPath === '' || is_dir($directoryPath) || mkdir($directoryPath, recursive: true))
                // @phpstan-ignore symplify.forbiddenFuncCall (Avoid using symfony/filesystem since this class is shared by all modules and not all of them rely on it)
                && file_put_contents($filePath, $contents, $flags) !== false,
        );

        if (!$isWritten) {
            throw self::createWriteException($filePath, $warningMessage);
        }
    }

    private static function isWritable(string $filePath): bool
    {
        if (is_file($filePath)) {
            return is_writable($filePath);
        }

        $existingDirectoryPath = Str::beforeLast($filePath, '/');

        while ($existingDirectoryPath !== '' && !is_dir($existingDirectoryPath)) {
            $existingDirectoryPath = Str::beforeLast($existingDirectoryPath, '/');
        }

        if ($existingDirectoryPath === '') {
            $existingDirectoryPath = Str::startsWith($filePath, '/') ? '/' : '.';
        }

        return !is_dir($filePath) && is_writable($existingDirectoryPath);
    }

    /**
     * @template TResult
     *
     * @param Closure(): TResult $nativeCall
     *
     * @return array{TResult, ?string}
     */
    private static function runWithWarningHandler(Closure $nativeCall): array
    {
        $warningMessage = null;

        set_error_handler(static function (int $level, string $message) use (&$warningMessage): bool {
            $warningMessage = Str::afterLast($message, '): ');

            return true;
        });

        try {
            $result = $nativeCall();
        } finally {
            restore_error_handler();
        }

        return [$result, $warningMessage];
    }

    private static function createWriteException(string $filePath, ?string $warningMessage): RuntimeException
    {
        return new RuntimeException(sprintf(
            'Unable to write file "%s"%s.',
            $filePath,
            $warningMessage === null ? '' : ': ' . $warningMessage,
        ));
    }
}
