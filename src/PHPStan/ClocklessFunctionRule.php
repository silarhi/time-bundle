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

use function count;
use function in_array;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;

/**
 * time(), date(), strtotime()…: the system clock, which a test cannot freeze, or PHP's zone, which the php.ini decides.
 *
 * @implements Rule<FuncCall>
 */
final class ClocklessFunctionRule implements Rule
{
    private const ADVICE = [
        'time' => 'reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now())',
        'mktime' => 'reads the system clock and PHP\'s zone: build the date from the clock or AppCalendar',
        'strtotime' => 'reads the system clock and PHP\'s zone: modify() a date of the clock, or AppCalendar',
        'date' => 'formats in PHP\'s zone: use DateFormatter, or format() a date of the clock',
    ];

    #[Override]
    public function getNodeType(): string
    {
        return FuncCall::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Name || ClockClass::isIn($scope)) {
            return [];
        }

        $function = $node->name->toLowerString();
        $advice = self::ADVICE[$function] ?? match (true) {
            'gmdate' === $function && count($node->getArgs()) < 2 => 'reads the system clock: format() a date of the clock',
            in_array($function, ['date_create', 'date_create_immutable'], true) && RelativeDate::readsTheClock($node->getArgs(), $scope) => 'reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now())',
            default => null,
        };
        if (null === $advice) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s() %s.', $function, $advice))
                ->identifier('silarhiTime.clock')
                ->build(),
        ];
    }
}
