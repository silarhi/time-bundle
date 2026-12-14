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

namespace Silarhi\TimeBundle\Tests\PHPUnit;

use DateTimeImmutable;
use LogicException;
use Override;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\PHPUnit\TimeConfiguration;
use Silarhi\TimeBundle\PHPUnit\TimeServicesTrait;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Symfony\Component\Clock\Clock;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\Clock\NativeClock;

final class TimeServicesTraitTest extends TestCase
{
    use TimeServicesTrait;

    #[Override]
    protected function tearDown(): void
    {
        TimeConfiguration::set(null);
    }

    public function testTheServicesOfTheConfiguration(): void
    {
        TimeConfiguration::set(new TimeConfiguration('Europe/Paris', 'America/New_York', false, 'fr', ['filename' => 'y-MM-dd_HHmmss']));

        self::assertSame('Europe/Paris', self::createTimeZones()->app()->getName());
        self::assertSame('America/New_York', self::createTimeZones()->system()->getName());
        self::assertSame('Asia/Tokyo', self::createTimeZones(userTimeZone: 'Asia/Tokyo')->user()->getName());
        self::assertSame('2026-12-12', self::createAppCalendar(clock: new MockClock('2026-12-11 23:30:00 UTC'))->today()->format('Y-m-d'));
        self::assertSame('2026-12-12_003000', self::createDateFormatter()->appDateTime(new DateTimeImmutable('2026-12-11 23:30:00 UTC'), 'filename'));
    }

    public function testTheCalendarReadsTheGlobalClockByDefault(): void
    {
        Clock::set(new MockClock('2026-12-11 23:30:00 UTC'));
        try {
            self::assertSame('2026-12-12', self::createAppCalendar('Europe/Paris')->today()->format('Y-m-d'));
        } finally {
            Clock::set(new NativeClock());
        }
    }

    public function testWithoutAConfigurationTheSystemZoneIsUtc(): void
    {
        self::assertSame('UTC', self::createTimeZones('Europe/Paris')->system()->getName());
    }

    public function testWithoutAConfigurationTheAppZoneIsNeeded(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No silarhi_time configuration');

        self::createTimeZones();
    }

    public function testTheZonesOfTheAppAndOfEveryUser(): void
    {
        self::assertSame('Europe/Paris', self::createTimeZones('Europe/Paris')->user()->getName());
        self::assertSame('Asia/Tokyo', self::createTimeZones('Europe/Paris')->forUser(new User('Asia/Tokyo'))->getName());
        self::assertSame('Asia/Tokyo', self::createTimeZones('Europe/Paris', 'Asia/Tokyo')->user()->getName());
        self::assertSame('Asia/Tokyo', self::createTimeZones('Europe/Paris', 'Asia/Tokyo')->forUser(new User('America/New_York'))->getName());
        self::assertSame('Europe/Paris', self::createTimeZones('Europe/Paris', 'Asia/Tokyo')->app()->getName());
    }

    public function testTheCalendarReadsTheClockOfTheTest(): void
    {
        // 23:30 UTC is already the next day in Paris
        $calendar = self::createAppCalendar('Europe/Paris', new MockClock('2026-12-11 23:30:00 UTC'));

        self::assertSame('2026-12-12', $calendar->today()->format('Y-m-d'));
    }

    public function testTheFormatterTakesTheFormatsOfTheConfiguration(): void
    {
        $formatter = self::createDateFormatter('Europe/Paris', 'fr', ['filename' => 'y-MM-dd_HHmmss'], 'America/New_York');
        $instant = new DateTimeImmutable('2026-12-11 23:30:00 UTC');

        self::assertSame('2026-12-12_003000', $formatter->appDateTime($instant, 'filename'));
        self::assertSame('11/12/2026 18:30', $formatter->userDateTime($instant));
    }
}
