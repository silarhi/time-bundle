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

namespace Silarhi\TimeBundle\Tests\PHPStan;

use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silarhi\TimeBundle\PHPStan\ClocklessDateRule;

/**
 * @extends RuleTestCase<ClocklessDateRule>
 */
final class ClocklessDateRuleTest extends RuleTestCase
{
    public function testTheCallsItReports(): void
    {
        $this->analyse([__DIR__ . '/Data/clock.php'], [
            ['new DateTimeImmutable() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', 10],
            ['new DateTime() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', 11],
            ['new DateTimeImmutable() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', 12],
            ['new DateTime() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', 13],
            // A relative date held in a variable, or built from literals: what PHPStan knows of the value
            ['new DateTimeImmutable() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', 35],
            ['new DateTimeImmutable() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()), today from AppCalendar::today().', 36],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new ClocklessDateRule();
    }
}
