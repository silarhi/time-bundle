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

use DateTimeImmutable;
use DateTimeZone;
use LogicException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\MockClock;

final class AppCalendarTest extends TestCase
{
    #[DataProvider('instants')]
    public function testTheAppDayOfAnInstant(string $instant, string $day): void
    {
        $calendar = new AppCalendar(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), new MockClock($instant));

        self::assertSame($day, $calendar->today()->format('Y-m-d'));
        self::assertSame($day, $calendar->dayOf(new DateTimeImmutable($instant))->format('Y-m-d'));
        // A calendar value: midnight in PHP's zone, as Doctrine's date_immutable gives it
        self::assertSame('00:00:00 ' . date_default_timezone_get(), $calendar->dayOf(new DateTimeImmutable($instant))->format('H:i:s e'));
    }

    /** @return iterable<string, array{string, string}> */
    public static function instants(): iterable
    {
        yield 'before midnight in Paris, winter' => ['2026-12-11 22:59:59 UTC', '2026-12-11'];
        yield 'midnight in Paris, winter' => ['2026-12-11 23:00:00 UTC', '2026-12-12'];
        yield 'midnight in Paris, summer' => ['2026-07-01 22:00:00 UTC', '2026-07-02'];
        yield 'an offset of its own' => ['2026-07-01 23:30:00-05:00', '2026-07-02'];
        yield 'the day DST starts' => ['2026-03-29 01:30:00 UTC', '2026-03-29'];
        yield 'the day DST ends' => ['2026-10-24 22:30:00 UTC', '2026-10-25'];
    }

    #[DataProvider('days')]
    public function testTheStartAndTheEndOfAnAppDay(string $day, string $start, string $end): void
    {
        $calendar = new AppCalendar(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), new MockClock());
        $utc = new DateTimeZone('UTC');

        self::assertSame($start, $calendar->startOfDay(new DateTimeImmutable($day))->setTimezone($utc)->format('Y-m-d H:i:s'));
        self::assertSame($end, $calendar->endOfDay(new DateTimeImmutable($day))->setTimezone($utc)->format('Y-m-d H:i:s'));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function days(): iterable
    {
        yield 'winter' => ['2027-01-15', '2027-01-14 23:00:00', '2027-01-15 23:00:00'];
        yield 'summer' => ['2026-07-01', '2026-06-30 22:00:00', '2026-07-01 22:00:00'];
        yield 'the day DST starts: 23 hours' => ['2026-03-29', '2026-03-28 23:00:00', '2026-03-29 22:00:00'];
        yield 'the day DST ends: 25 hours' => ['2026-10-25', '2026-10-24 22:00:00', '2026-10-25 23:00:00'];
    }

    public function testACalendarSetIsTheOneOfTheCodeWithoutServices(): void
    {
        $calendar = new AppCalendar(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)), new MockClock('2026-12-11 23:30:00 UTC'));
        AppCalendar::set($calendar);

        try {
            self::assertSame($calendar, AppCalendar::get());
            self::assertSame('2026-12-12', AppCalendar::get()->today()->format('Y-m-d'));
        } finally {
            AppCalendar::set(null);
        }
    }

    public function testNoCalendarFailsLoudly(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No AppCalendar: boot a kernel with the Time Bundle, or set one with AppCalendar::set().');

        AppCalendar::get();
    }
}
