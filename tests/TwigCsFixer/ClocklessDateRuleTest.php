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

namespace Silarhi\TimeBundle\Tests\TwigCsFixer;

use Silarhi\TimeBundle\TwigCsFixer\ClocklessDateRule;
use TwigCsFixer\Test\AbstractRuleTestCase;

final class ClocklessDateRuleTest extends AbstractRuleTestCase
{
    public function testTheDatesItReports(): void
    {
        $advice = 'reads the system clock: pass now from the clock (ClockInterface::now()), today from app_today().';

        $this->checkRule(new ClocklessDateRule(), [
            'ClocklessDate.Error:1' => 'date() ' . $advice,
            'ClocklessDate.Error:2' => "date('now') " . $advice,
            'ClocklessDate.Error:3' => "date('-90 days') " . $advice,
            'ClocklessDate.Error:4' => "'today'|app_format_date " . $advice,
            'ClocklessDate.Error:5' => "'next monday'|calendar_format_date " . $advice,
            'ClocklessDate.Error:6' => "'now'|date_modify " . $advice,
            'ClocklessDate.Error:7' => "'10:00'|user_format_time " . $advice,
        ]);
    }
}
