<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule;

use Brnshkr\Config\PhpStan\Rule\Trait\RuleTrait;
use Brnshkr\Config\Str;
use Brnshkr\Config\Tests\PhpStan\Rule\TagDescriptionRuleTest;
use Override;
use PhpParser\Comment\Doc;
use PhpParser\Node;
use PhpParser\Node\Param;
use PhpParser\Node\Stmt;
use PhpParser\NodeAbstract;
use PHPStan\Analyser\Scope;
use PHPStan\Node\VirtualNode;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function array_filter;
use function array_map;
use function array_values;
use function count;
use function lcfirst;
use function sprintf;

/**
 * Requires every tag description to take one shape, on `@api` and `@internal` symbols alike.
 *
 * `@param`, `@property`, and `@template` put a dash between the declaration and the description,
 * `@return` and `@throws` take none, and a description is a lowercase fragment without a closing period.
 * A `@throws` description names the condition, opening with `when` or `unless`.
 *
 * A capital letter counts as a sentence start only when a lowercase letter or a space follows it,
 * so `URL` and `PHPStan` pass, and so does a backticked first word.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @phpstan-import-type DocTag from RuleTrait
 *
 * @implements Rule<NodeAbstract>
 *
 * @see https://github.com/brnshkr/config/blob/master/docs/php/phpstan/rules/TagDescriptionRule.md
 * @see TagDescriptionRuleTest
 */
final readonly class TagDescriptionRule implements Rule
{
    use RuleTrait;

    public const array DESCRIPTION_DASHES = [
        'param'    => true,
        'property' => true,
        'template' => true,
        'return'   => false,
        'throws'   => false,
    ];

    public const array THROWS_DESCRIPTION_WORDS = [
        'when',
        'unless',
    ];

    /**
     * @internal invoked by PHPStan
     */
    #[Override]
    public function getNodeType(): string
    {
        return NodeAbstract::class;
    }

    /**
     * @internal invoked by PHPStan
     *
     * @return list<IdentifierRuleError>
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $isDocumentable = ($node instanceof Stmt || $node instanceof Param) && !$node instanceof VirtualNode;
        $doc            = $isDocumentable ? $node->getDocComment() : null;

        if (!$doc instanceof Doc) {
            return [];
        }

        $tags      = self::getDocTags($doc->getText());
        $fixedText = self::getFixedDocText($doc->getText(), $tags);

        return array_values(array_filter(
            array_map(
                static fn (array $tag): ?IdentifierRuleError => self::checkTag($tag, $doc->getStartLine(), $node, $fixedText),
                $tags,
            ),
            static fn (?IdentifierRuleError $identifierRuleError): bool => $identifierRuleError instanceof IdentifierRuleError,
        ));
    }

    /**
     * @param DocTag $tag
     */
    private static function checkTag(array $tag, int $docLine, Param|Stmt $node, ?string $fixedText): ?IdentifierRuleError
    {
        $problem = self::getProblem($tag['kind'], $tag['description']);

        if ($problem === null) {
            return null;
        }

        $ruleErrorBuilder = RuleErrorBuilder::message(sprintf('The `%s` description %s.', $tag['tag'], $problem))
            ->identifier(self::getIdentifier())
            ->line($docLine + $tag['startLine'] - 1)
        ;

        if ($fixedText !== null && self::getFixedDescription($tag) !== null) {
            $ruleErrorBuilder->fixNode($node, static function (Param|Stmt $fixedNode) use ($fixedText): Param|Stmt {
                $fixedNode->setDocComment(new Doc($fixedText));

                return $fixedNode;
            });
        }

        return $ruleErrorBuilder->build();
    }

    /**
     * @param DocTag['kind'] $kind
     */
    private static function getProblem(string $kind, string $description): ?string
    {
        if (Str::isEmpty($description)) {
            return null;
        }

        $isDashed = Str::startsWith($description, '-');
        $prose    = $isDashed ? Str::trim($description, '- ', 'start') : $description;

        $isWordMissing = $kind === 'throws' && !Str::startsWithAny(
            $prose,
            array_map(static fn (string $word): string => $word . ' ', self::THROWS_DESCRIPTION_WORDS),
        );

        return match (true) {
            $isDashed !== self::DESCRIPTION_DASHES[$kind] => $isDashed ? 'takes no leading dash' : 'needs a leading dash',
            Str::isEmpty($prose)                          => null,
            $isWordMissing                                => sprintf('starts with %s', Str::joinAsQuotedList(self::THROWS_DESCRIPTION_WORDS, 'disjunction', '`')),
            self::isSentence($prose)                      => 'starts lowercase and ends without a period',
            default                                       => null,
        };
    }

    private static function isSentence(string $prose): bool
    {
        return self::startsAsSentence($prose) || Str::endsWith($prose, '.');
    }

    private static function startsAsSentence(string $prose): bool
    {
        return Str::match($prose, '/^\p{Lu}[\s\p{Ll}]/') !== [];
    }

    /**
     * @param DocTag $tag
     */
    private static function getFixedDescription(array $tag): ?string
    {
        $prose = Str::trim(Str::trim($tag['description'], '- ', 'start'), '.', 'end');

        if (self::startsAsSentence($prose)) {
            $prose = lcfirst($prose);
        }

        $description = (self::DESCRIPTION_DASHES[$tag['kind']] ? '- ' : '') . $prose;

        return Str::isEmpty($prose) || self::getProblem($tag['kind'], $description) !== null ? null : $description;
    }

    /**
     * @param list<DocTag> $tags
     */
    private static function getFixedDocText(string $docText, array $tags): ?string
    {
        $lines = Str::split($docText, "\n");

        foreach ($tags as $tag) {
            $fixedDescription = self::getProblem($tag['kind'], $tag['description']) === null
                ? null
                : self::getFixedDescription($tag);

            if ($fixedDescription === null) {
                continue;
            }

            $descriptionLines = Str::split($tag['description'], "\n");
            $fixedLines       = Str::split($fixedDescription, "\n");
            $lastIndex        = count($descriptionLines) - 1;

            foreach ([0 => $tag['startLine'] - 1, $lastIndex => $tag['endLine'] - 1] as $index => $lineIndex) {
                $line            = Str::trim($lines[$lineIndex] ?? '', " \t\r", 'end');
                $descriptionLine = Str::trim($descriptionLines[$index] ?? '');
                $fixedLine       = $fixedLines[$index] ?? null;

                if ($fixedLine === null || Str::isEmpty($descriptionLine) || !Str::endsWith($line, $descriptionLine)) {
                    return null;
                }

                $lines[$lineIndex] = Str::trimSuffix($line, $descriptionLine) . Str::trim($fixedLine);
            }
        }

        return Str::join($lines, "\n");
    }
}
