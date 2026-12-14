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
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;
use function strtolower;

/**
 * new DateTimeImmutable(), new DateTime('today'): now read from the system clock, which a test cannot freeze, and a day
 * of PHP's zone, not of the app's. A clock (ClockInterface) may.
 *
 * @implements Rule<New_>
 */
final class ClocklessDateRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return New_::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->class instanceof Name || ClockClass::isIn($scope)) {
            return [];
        }

        $class = $scope->resolveName($node->class);
        if (!in_array(strtolower($class), ['datetime', 'datetimeimmutable'], true) || !RelativeDate::readsTheClock($node->getArgs(), $scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('new %s() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', $class))
                ->identifier('silarhiTime.clock')
                ->build(),
        ];
    }
}
