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

namespace Silarhi\TimeBundle\Tests\Fixtures\PHPUnit\Kernel;

use function date_default_timezone_get;

use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\PHPUnit\TimeServicesTrait;

/** The configuration of AppKernel, which phpunit.xml does not repeat */
final class ConfigurationTest extends TestCase
{
    use TimeServicesTrait;

    public function testTheRunIsInTheSystemZone(): void
    {
        // set_php_timezone: as the kernel sets it when it boots
        self::assertSame('Asia/Tokyo', date_default_timezone_get());
    }

    public function testEachTestHasTheCalendarOfTheApp(): void
    {
        self::assertSame('America/New_York', AppCalendar::get()->startOfDay(new DateTimeImmutable('2026-12-11'))->getTimezone()->getName());
    }

    public function testTheServicesOfTheTestFollowTheConfiguration(): void
    {
        $zones = self::createTimeZones();
        self::assertSame('America/New_York', $zones->app()->getName());
        self::assertSame('Asia/Tokyo', $zones->system()->getName());

        // The locale and the formats of the configuration
        $formatter = self::createDateFormatter();
        $instant = new DateTimeImmutable('2026-12-11 23:30:00 UTC');
        self::assertSame('2026-12-11_183000', $formatter->appDateTime($instant, 'filename'));
        self::assertSame('11/12/2026 à 18:30', $formatter->appDateTime($instant, 'receipt'));
        self::assertSame('11/12/2026', $formatter->appDate($instant));
    }
}
