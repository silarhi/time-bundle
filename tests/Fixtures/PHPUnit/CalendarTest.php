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

namespace Silarhi\TimeBundle\Tests\Fixtures\PHPUnit;

use Override;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

/** app_timezone gives each test an AppCalendar::get(), from setUp() on, on the global clock */
final class CalendarTest extends TestCase
{
    private string $dayOfSetUp = '';

    #[Override]
    protected function setUp(): void
    {
        Clock::set(new MockClock('2026-12-11 23:30:00 UTC'));
        $this->dayOfSetUp = AppCalendar::get()->today()->format('Y-m-d');
    }

    #[Override]
    protected function tearDown(): void
    {
        Clock::set(new NativeClock());
    }

    public function testTheCalendarOfTheTestReadsTheGlobalClockInTheAppZone(): void
    {
        // 23:30 UTC is already the next day in Paris
        self::assertSame('2026-12-12', $this->dayOfSetUp);

        Clock::set(new MockClock('2026-12-11 12:00:00 UTC'));
        self::assertSame('2026-12-11', AppCalendar::get()->today()->format('Y-m-d'));
    }
}
