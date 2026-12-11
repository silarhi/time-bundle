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
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\PHPUnit\TimeServicesTrait;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Symfony\Component\Clock\MockClock;

final class TimeServicesTraitTest extends TestCase
{
    use TimeServicesTrait;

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
