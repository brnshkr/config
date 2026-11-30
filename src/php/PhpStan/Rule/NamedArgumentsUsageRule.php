<?php

declare(strict_types=1);

namespace Brnshkr\Config\PhpStan\Rule;

use Brnshkr\Config\PhpStan\Reflection;
use Brnshkr\Config\PhpStan\Rule\Trait\RuleTrait;
use Brnshkr\Config\Tests\PhpStan\Rule\NamedArgumentsUsageRuleTest;
use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Name;
use PhpParser\NodeAbstract;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use ReflectionException;

use function array_any;
use function sprintf;

/**
 * Requires a call to a `@named-arguments` symbol to name every argument it passes.
 *
 * The payoff is that a parameter can be inserted _before_ an existing one without breaking a caller,
 * since no caller depends on position. That only holds while every argument is named, so a single
 * positional argument is reported. PHPStan already reports the opposite mistake
 * — naming an argument of a `@no-named-arguments` symbol.
 *
 * `@internal` does not excuse a call, and a method may override its class either way
 * — the nearer declaration wins.
 *
 * @api
 *
 * @no-named-arguments
 *
 * @implements Rule<NodeAbstract>
 *
 * @see https://github.com/brnshkr/config/blob/master/docs/php/phpstan/rules/NamedArgumentsUsageRule.md
 * @see NamedArgumentsUsageRuleTest
 */
final readonly class NamedArgumentsUsageRule implements Rule
{
    use RuleTrait;

    /**
     * @internal invoked by PHPStan
     *
     * @param ReflectionProvider $reflectionProvider - PHPStan reflection provider (auto-wired)
     */
    public function __construct(
        private ReflectionProvider $reflectionProvider,
    ) {}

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
     *
     * @throws ReflectionException
     */
    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node instanceof New_ && !$node instanceof StaticCall && !$node instanceof MethodCall) {
            return [];
        }

        $methodName = match (true) {
            $node instanceof New_                  => '__construct',
            $node->name instanceof Node\Identifier => $node->name->toString(),
            default                                => null,
        };

        $arguments = Reflection::getArguments($node);

        if ($methodName === null || !self::hasPositionalArgument($arguments)) {
            return [];
        }

        $classReflection = $node instanceof MethodCall
            ? $this->resolveCalledClass($node, $scope, $methodName)
            : $this->resolveNamedClass($node->class, $scope, $methodName);

        if (!$classReflection instanceof ClassReflection) {
            return [];
        }

        $ruleErrorBuilder = RuleErrorBuilder::message(self::getPositionalArgumentMessage(
            sprintf('%s::%s()', $classReflection->getName(), $methodName),
        ))
            ->identifier(self::getIdentifier())
            ->line($node->getStartLine())
        ;

        $parameterNameByPosition = self::getParameterNameByPosition($classReflection, $methodName, $arguments);

        if ($parameterNameByPosition !== null) {
            $ruleErrorBuilder->fixNode($node, static function (New_|StaticCall|MethodCall $call) use ($parameterNameByPosition): New_|StaticCall|MethodCall {
                foreach ($call->args as $position => $argument) {
                    if ($argument instanceof Arg && isset($parameterNameByPosition[$position])) {
                        $call->args[$position] = new Arg($argument->value, $argument->byRef, $argument->unpack, [], new Node\Identifier($parameterNameByPosition[$position]));
                    }
                }

                return $call;
            });
        }

        return [$ruleErrorBuilder->build()];
    }

    /**
     * @throws ReflectionException
     */
    private function resolveNamedClass(Node $class, Scope $scope, string $methodName): ?ClassReflection
    {
        if (!$class instanceof Name) {
            return null;
        }

        $classReflection = $this->findClass($scope->resolveName($class));

        return $classReflection instanceof ClassReflection
            && self::requiresNamedArguments($classReflection, $methodName)
            && self::isCallerBound($classReflection, $scope, $methodName)
            ? $classReflection
            : null;
    }

    /**
     * @throws ReflectionException
     */
    private function resolveCalledClass(MethodCall $methodCall, Scope $scope, string $methodName): ?ClassReflection
    {
        foreach ($scope->getType($methodCall->var)->getObjectClassNames() as $className) {
            $classReflection = $this->findClass($className);

            if ($classReflection instanceof ClassReflection
                && self::requiresNamedArguments($classReflection, $methodName)
                && self::isCallerBound($classReflection, $scope, $methodName)
            ) {
                return $classReflection;
            }
        }

        return null;
    }

    /**
     * @param array<array-key, Arg> $arguments
     *
     * @return ?array<array-key, string>
     *
     * @throws ReflectionException
     */
    private static function getParameterNameByPosition(ClassReflection $classReflection, string $methodName, array $arguments): ?array
    {
        $nativeReflection = $classReflection->getNativeReflection();

        if (!$nativeReflection->hasMethod($methodName)) {
            return null;
        }

        $parameters              = $nativeReflection->getMethod($methodName)->getParameters();
        $parameterNameByPosition = [];

        foreach ($arguments as $position => $argument) {
            if ($argument->name instanceof Node\Identifier) {
                continue;
            }

            $parameter = $parameters[$position] ?? null;

            if ($argument->unpack || $parameter === null || $parameter->isVariadic()) {
                return null;
            }

            $parameterNameByPosition[$position] = $parameter->getName();
        }

        return $parameterNameByPosition;
    }

    /**
     * @throws ReflectionException
     */
    private static function isCallerBound(ClassReflection $classReflection, Scope $scope, ?string $methodName): bool
    {
        if ($scope->getClassReflection()?->getName() === $classReflection->getName()) {
            return false;
        }

        if ($methodName === null) {
            return true;
        }

        $nativeReflection = $classReflection->getNativeReflection();

        if (!$nativeReflection->hasMethod($methodName)) {
            return true;
        }

        return $nativeReflection->getMethod($methodName)->isPublic();
    }

    private function findClass(string $className): ?ClassReflection
    {
        return $this->reflectionProvider->hasClass($className)
            ? $this->reflectionProvider->getClass($className)
            : null;
    }

    /**
     * @param array<array-key, Arg> $arguments
     */
    private static function hasPositionalArgument(array $arguments): bool
    {
        return array_any($arguments, static fn (Arg $arg): bool => !$arg->name instanceof Node\Identifier);
    }
}
