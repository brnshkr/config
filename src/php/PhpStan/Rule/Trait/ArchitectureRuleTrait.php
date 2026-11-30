<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule\Trait;

use Brnshkr\Config\PhpStan\Rule\Architecture\MethodAttributeSelector;
use Brnshkr\Config\Str;
use PHPat\Selector\Selector;
use PHPat\Selector\SelectorInterface;
use PHPat\Test\Builder\BuildStep;
use PHPat\Test\PHPat;

use function array_map;
use function array_merge;
use function sprintf;

/**
 * @internal
 */
trait ArchitectureRuleTrait
{
    /**
     * @param list<non-empty-string> $namespaces
     *
     * @return list<SelectorInterface>
     */
    private static function buildNamespaceSelectors(array $namespaces): array
    {
        return array_map(static fn (string $namespace): SelectorInterface => Selector::inNamespace($namespace), $namespaces);
    }

    /**
     * @param non-empty-string|SelectorInterface $namespace
     */
    private static function selectNamespace(string|SelectorInterface $namespace): SelectorInterface
    {
        return $namespace instanceof SelectorInterface ? $namespace : Selector::inNamespace($namespace);
    }

    /**
     * @param non-empty-string $root
     * @param list<non-empty-string> $excludedNamespaces
     */
    private static function selectProductionClassesIn(string $root, array $excludedNamespaces): SelectorInterface
    {
        return $excludedNamespaces === []
            ? Selector::inNamespace($root)
            : Selector::AllOf(
                Selector::inNamespace($root),
                Selector::Not(Selector::AnyOf(...self::buildNamespaceSelectors($excludedNamespaces))),
            );
    }

    private static function selectClasses(SelectorInterface $selector): SelectorInterface
    {
        return Selector::AllOf(
            $selector,
            Selector::Not(Selector::isInterface()),
            Selector::Not(Selector::isEnum()),
            Selector::Not(Selector::isTrait()),
        );
    }

    private static function selectInstantiableClasses(SelectorInterface $selector): SelectorInterface
    {
        return Selector::AllOf(self::selectClasses($selector), Selector::Not(Selector::isAbstract()));
    }

    /**
     * @param non-empty-string $suffix
     */
    private static function selectByClassnameSuffix(string $suffix): SelectorInterface
    {
        return Selector::classname(sprintf('/%s$/', $suffix), true);
    }

    /**
     * @param non-empty-string ...$attributes
     */
    private static function selectByAttribute(string ...$attributes): SelectorInterface
    {
        return Selector::AnyOf(...array_merge(...array_map(static fn (string $attribute): array => [
            Selector::appliesAttribute($attribute),
            new MethodAttributeSelector($attribute),
        ], $attributes)));
    }

    /**
     * @param non-empty-string $root
     * @param non-empty-list<SelectorInterface> $detection
     * @param non-empty-string $targetSegment
     * @param non-empty-string $noun
     */
    private static function buildPlacementRule(string $root, array $detection, string $targetSegment, string $noun): BuildStep
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(Selector::inNamespace($root), ...$detection))
            ->should()
            ->beNamed(sprintf(
                '/^%s\\\%s\\\.+$/',
                Str::quoteRegex($root),
                Str::quoteRegex($targetSegment),
            ), regex: true)
            ->because(sprintf('%s must reside in %s\%s\*.', $noun, $root, $targetSegment))
        ;
    }

    /**
     * @param non-empty-string $root
     * @param non-empty-list<SelectorInterface> $detection
     * @param non-empty-string $targetSegment
     * @param non-empty-string $noun
     */
    private static function buildNestedPlacementRule(string $root, array $detection, string $targetSegment, string $noun): BuildStep
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(Selector::inNamespace($root), ...$detection))
            ->should()
            ->beNamed(self::buildNestedSegmentPattern($root, $targetSegment), regex: true)
            ->because(sprintf('%s must reside in …\%s\*.', $noun, $targetSegment))
        ;
    }

    /**
     * @param non-empty-string $root
     * @param non-empty-list<SelectorInterface> $detection
     * @param non-empty-string $targetSegment
     * @param non-empty-string $noun
     */
    private static function buildRolePlacementRule(string $root, array $detection, string $targetSegment, string $noun): BuildStep
    {
        return PHPat::rule()
            ->classes(Selector::AllOf(Selector::inNamespace($root), ...$detection))
            ->should()
            ->beNamed(sprintf(
                '/^%s\\\(?:[^\\\]+\\\)*%s\\\.+$/',
                Str::quoteRegex($root),
                Str::quoteRegex($targetSegment),
            ), regex: true)
            ->because(sprintf('%s must reside in %s\…\%s\*.', $noun, $root, $targetSegment))
        ;
    }

    /**
     * @param non-empty-string $root
     * @param non-empty-string $roleSegment
     */
    private static function selectInRoleNamespace(string $root, string $roleSegment): SelectorInterface
    {
        return Selector::inNamespace(sprintf(
            '/^%s\\\(?:[^\\\]+\\\)*%s(?:\\\|$)/',
            Str::quoteRegex($root),
            Str::quoteRegex($roleSegment),
        ), regex: true);
    }

    /**
     * @param non-empty-string $root
     * @param non-empty-string $targetSegment
     *
     * @return non-empty-string
     */
    private static function buildNestedSegmentPattern(string $root, string $targetSegment): string
    {
        return sprintf(
            '/^%s\\\(?:[^\\\]+\\\)*%s\\\[^\\\]+$/',
            Str::quoteRegex($root),
            Str::quoteRegex($targetSegment),
        );
    }

    /**
     * @param non-empty-string $sourceNamespace
     * @param non-empty-list<non-empty-string> $forbiddenNamespaces
     * @param non-empty-string $because
     */
    private static function buildNamespacesIsolationRule(string $sourceNamespace, array $forbiddenNamespaces, string $because): BuildStep
    {
        return PHPat::rule()
            ->classes(Selector::inNamespace($sourceNamespace))
            ->shouldNot()
            ->dependOn()
            ->classes(...self::buildNamespaceSelectors($forbiddenNamespaces))
            ->because($because)
        ;
    }

    /**
     * @param non-empty-string $baseClass
     * @param non-empty-string $because
     */
    private static function buildMustExtendRule(SelectorInterface $selector, string $baseClass, string $because): BuildStep
    {
        return PHPat::rule()
            ->classes(self::selectClasses($selector))
            ->should()
            ->extend()
            ->classes(Selector::classname($baseClass))
            ->because($because)
        ;
    }

    /**
     * @param non-empty-string $interface
     * @param non-empty-string $because
     */
    private static function buildMustImplementRule(SelectorInterface $selector, string $interface, string $because): BuildStep
    {
        return PHPat::rule()
            ->classes(self::selectClasses($selector))
            ->should()
            ->implement()
            ->classes(Selector::classname($interface))
            ->because($because)
        ;
    }

    /**
     * @param non-empty-string|SelectorInterface $source
     * @param non-empty-string|SelectorInterface $forbidden
     * @param non-empty-string $because
     */
    private static function buildNamespaceIsolationRule(
        string|SelectorInterface $source,
        string|SelectorInterface $forbidden,
        string $because,
    ): BuildStep {
        return PHPat::rule()
            ->classes(self::selectNamespace($source))
            ->shouldNot()
            ->dependOn()
            ->classes(self::selectNamespace($forbidden))
            ->because($because)
        ;
    }

    /**
     * @param non-empty-string|SelectorInterface $source
     * @param non-empty-string $forbiddenClass
     * @param non-empty-string $because
     */
    private static function buildClassIsolationRule(string|SelectorInterface $source, string $forbiddenClass, string $because): BuildStep
    {
        return PHPat::rule()
            ->classes(self::selectNamespace($source))
            ->shouldNot()
            ->dependOn()
            ->classes(Selector::classname($forbiddenClass))
            ->because($because)
        ;
    }

    /**
     * @param non-empty-string $root
     * @param non-empty-list<non-empty-string> $allowedFolders
     * @param non-empty-string $presetLabel
     */
    private static function buildRoleFoldersExhaustiveRule(string $root, array $allowedFolders, string $presetLabel): BuildStep
    {
        $foldersAlternation = Str::join(array_map(Str::quoteRegex(...), $allowedFolders), '|');

        return PHPat::rule()
            ->classes(Selector::inNamespace($root))
            ->should()
            ->beNamed(sprintf(
                // eslint-disable-next-line regexp/no-useless-non-capturing-group -- The placeholder is filled with an alternation
                '/^%s\\\(?:%s)\\\.+$/',
                Str::quoteRegex($root),
                $foldersAlternation,
            ), regex: true)
            ->because(sprintf(
                '%s classes inside %s must reside in one of the allowed role folders: %s.',
                $presetLabel,
                $root,
                Str::joinAsQuotedList($allowedFolders, 'disjunction'),
            ))
        ;
    }
}
