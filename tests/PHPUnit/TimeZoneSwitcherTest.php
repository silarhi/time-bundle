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

use function date_default_timezone_get;
use function date_default_timezone_set;

use LogicException;
use Override;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;
use Silarhi\TimeBundle\PHPUnit\TimeZoneSwitcher;
use Silarhi\TimeBundle\Tests\Fixtures\PHPUnit\InTokyo;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\MockClock;

final class TimeZoneSwitcherTest extends TestCase
{
    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
    }

    public function testTheZoneOfTheMethodWinsOverTheClass(): void
    {
        $switcher = new TimeZoneSwitcher();

        $switcher->apply(InTokyo::class, 'inNewYork');
        self::assertSame('America/New_York', date_default_timezone_get());
        $switcher->restore();
        self::assertSame('UTC', date_default_timezone_get());

        $switcher->apply(InTokyo::class, 'inTheZoneOfTheClass');
        self::assertSame('Asia/Tokyo', date_default_timezone_get());
        $switcher->restore();
        self::assertSame('UTC', date_default_timezone_get());
    }

    public function testATestWithoutAttributeKeepsTheZone(): void
    {
        $switcher = new TimeZoneSwitcher();

        $switcher->apply(self::class, 'testATestWithoutAttributeKeepsTheZone');
        $switcher->restore();

        self::assertSame('UTC', date_default_timezone_get());
    }

    public function testAnUnknownZoneFailsLoudly(): void
    {
        $this->expectException(InvalidTimeZoneException::class);

        (new TimeZoneSwitcher())->apply(InTokyo::class, 'onMars');
    }

    public function testACalendarIsTheOneOfEachTest(): void
    {
        $calendar = new AppCalendar(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), new MockClock());
        $switcher = new TimeZoneSwitcher($calendar);

        $switcher->apply(InTokyo::class, 'inNewYork');
        self::assertSame($calendar, AppCalendar::get());

        $switcher->restore();
        $this->expectException(LogicException::class);
        AppCalendar::get();
    }
}
