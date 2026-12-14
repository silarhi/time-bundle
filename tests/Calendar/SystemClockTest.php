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

namespace Silarhi\TimeBundle\Tests\Calendar;

use function date_default_timezone_get;

use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\SystemClock;
use Symfony\Component\Clock\NativeClock;

final class SystemClockTest extends TestCase
{
    public function testNowIsTheSystemClockInPhpsZone(): void
    {
        $before = (new NativeClock())->now();
        $now = (new SystemClock())->now();
        $after = (new NativeClock())->now();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual($after, $now);
        self::assertSame(date_default_timezone_get(), $now->getTimezone()->getName());
    }
}
