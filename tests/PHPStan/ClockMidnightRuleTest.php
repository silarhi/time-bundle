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
use Silarhi\TimeBundle\PHPStan\ClockMidnightRule;

/**
 * @extends RuleTestCase<ClockMidnightRule>
 */
final class ClockMidnightRuleTest extends RuleTestCase
{
    public function testMidnightOfNowIsReportedNotOfADay(): void
    {
        $this->analyse([__DIR__ . '/Data/midnight.php'], [
            ['setTime() on now is midnight in PHP\'s zone, not in the app zone: take the day from AppCalendar (today(), startOfDay()).', 10],
            ['setTime() on now is midnight in PHP\'s zone, not in the app zone: take the day from AppCalendar (today(), startOfDay()).', 11],
            ['modify() on now is midnight in PHP\'s zone, not in the app zone: take the day from AppCalendar (today(), startOfDay()).', 12],
            ['modify() on now is midnight in PHP\'s zone, not in the app zone: take the day from AppCalendar (today(), startOfDay()).', 13],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new ClockMidnightRule();
    }
}
