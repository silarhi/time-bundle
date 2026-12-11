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
use Silarhi\TimeBundle\PHPStan\ClocklessFunctionRule;

/**
 * @extends RuleTestCase<ClocklessFunctionRule>
 */
final class ClocklessFunctionRuleTest extends RuleTestCase
{
    public function testTheCallsItReports(): void
    {
        $this->analyse([__DIR__ . '/Data/clock.php'], [
            ['time() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()).', 17],
            ["date() formats in PHP's zone: use DateFormatter, or format() a date of the clock.", 18],
            ["mktime() reads the system clock and PHP's zone: build the date from the clock or AppCalendar.", 19],
            ["strtotime() reads the system clock and PHP's zone: modify() a date of the clock, or AppCalendar.", 20],
            ['gmdate() reads the system clock: format() a date of the clock.', 21],
            ['date_create() reads the system clock: take now from the clock (ClockInterface::now(), Clock::get()->now()).', 23],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new ClocklessFunctionRule();
    }
}
