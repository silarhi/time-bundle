<?php

declare(strict_types=1);

/*
 * This file is part of the Time Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\TimeBundle\PHPStan;

use function in_array;

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use Psr\Clock\ClockInterface;

use function sprintf;
use function strtolower;

/**
 * Midnight of now in PHP's zone: $clock->now()->setTime(0, 0), ->modify('today'), the same through
 * createFromInterface(). Only straight from a clock: setTime(0, 0) on a date already of a day is no mistake.
 *
 * @implements Rule<MethodCall>
 */
final class ClockMidnightRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || !$this->isMidnight($node, $scope) || !$this->isNow($node->var, $scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s() on now is midnight in PHP\'s zone, not in the app zone: take the day from AppCalendar (today(), startOfDay()).', $node->name->toString()))
                ->identifier('silarhiTime.midnight')
                ->build(),
        ];
    }

    private function isMidnight(MethodCall $call, Scope $scope): bool
    {
        $name = $call->name instanceof Identifier ? strtolower($call->name->toString()) : '';
        $args = $call->getArgs();

        if ('settime' === $name) {
            foreach ($args as $arg) {
                $values = $scope->getType($arg->value)->getConstantScalarValues();
                if ([0] !== $values) {
                    return false;
                }
            }

            return [] !== $args;
        }

        if ('modify' === $name && isset($args[0])) {
            foreach ($scope->getType($args[0]->value)->getConstantStrings() as $string) {
                if (RelativeDate::isMidnight($string->getValue())) {
                    return true;
                }
            }
        }

        return false;
    }

    /** $clock->now(), also through DateTimeImmutable::createFromInterface() or createFromMutable() */
    private function isNow(Expr $expr, Scope $scope): bool
    {
        if ($expr instanceof StaticCall && $expr->name instanceof Identifier && in_array(strtolower($expr->name->toString()), ['createfrominterface', 'createfrommutable'], true)) {
            $first = $expr->getArgs()[0] ?? null;

            return $first instanceof Arg && $this->isNow($first->value, $scope);
        }

        return $expr instanceof MethodCall
            && $expr->name instanceof Identifier
            && 'now' === strtolower($expr->name->toString())
            && (new ObjectType(ClockInterface::class))->isSuperTypeOf($scope->getType($expr->var))->yes();
    }
}
