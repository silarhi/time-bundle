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

use Silarhi\TimeBundle\TwigCsFixer\TimeStandard;
use TwigCsFixer\Test\AbstractRuleTestCase;

final class TimeStandardTest extends AbstractRuleTestCase
{
    public function testItHoldsTheRulesOfTheBundle(): void
    {
        $this->checkRule((new TimeStandard())->getRules(), [
            'PhpZoneFilter.date:1' => "The date filter formats in Twig's zone (twig.date.timezone, else PHP's): use app_format_*, user_format_*, calendar_format_date, iso_date or iso_datetime.",
            'ClocklessDate.Error:1' => "'now'|date reads the system clock: pass now from the clock (ClockInterface::now()), today from app_today().",
        ]);
    }
}
