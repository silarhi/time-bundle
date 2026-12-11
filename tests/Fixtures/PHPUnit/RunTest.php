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

use function date_default_timezone_get;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\AppCalendar;

/** Run after ZonesTest: its zones are restored, the zone of the run is back */
final class RunTest extends TestCase
{
    public function testTheZoneOfTheRun(): void
    {
        self::assertSame('Pacific/Kiritimati', date_default_timezone_get());
    }

    public function testEachTestHasTheCalendarOfTheApp(): void
    {
        // The day of Paris, whatever the zone of the run
        self::assertSame('Europe/Paris', AppCalendar::get()->startOfDay(new DateTimeImmutable('2026-12-11'))->getTimezone()->getName());
    }
}
