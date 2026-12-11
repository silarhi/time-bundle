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

namespace Silarhi\TimeBundle\PHPUnit;

use Psr\Clock\ClockInterface;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;

/**
 * For a service a test builds by hand: the services of the bundle without a kernel, read from a clock of the test. In
 * a KernelTestCase, take them from the container, which follows the configuration.
 */
trait TimeServicesTrait
{
    /**
     * $userTimeZone: the zone every user reads in. Without it, nobody is logged in (the app zone) and a user given
     * reads in their own zone, as with UserTimeZoneResolver.
     */
    public static function createTimeZones(string $appTimeZone, ?string $userTimeZone = null): TimeZones
    {
        $resolver = new UserTimeZoneResolver(null);
        if (null !== $userTimeZone) {
            $resolver = new MockUserTimeZoneResolver($resolver);
            $resolver->mock(TimeZones::create($userTimeZone));
        }

        return new TimeZones($appTimeZone, $resolver);
    }

    public static function createAppCalendar(string $appTimeZone, ClockInterface $clock): AppCalendar
    {
        return new AppCalendar(self::createTimeZones($appTimeZone), $clock);
    }

    /**
     * @param array<string, string> $formats the formats of the configuration, by name
     */
    public static function createDateFormatter(string $appTimeZone, string $locale, array $formats = [], ?string $userTimeZone = null): DateFormatter
    {
        return new DateFormatter(self::createTimeZones($appTimeZone, $userTimeZone), $locale, $formats);
    }
}
