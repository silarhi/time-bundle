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

use function class_exists;

use LogicException;
use Psr\Clock\ClockInterface;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Clock\NativeClock;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\Clock;

/**
 * For a service a test builds by hand: the services of the bundle without a kernel, read from a clock of the test. In
 * a KernelTestCase, take them from the container, which follows the configuration.
 *
 * What a method is not given comes from the silarhi_time configuration of the app, which TimeZoneExtension reads.
 */
trait TimeServicesTrait
{
    /**
     * $userTimeZone: the zone every user reads in. Without it, nobody is logged in (the app zone) and a user given
     * reads in their own zone, as with UserTimeZoneResolver. The system zone: UTC without a configuration.
     *
     * @throws LogicException when the app zone is not given and no configuration was read
     */
    public static function createTimeZones(?string $appTimeZone = null, ?string $userTimeZone = null, ?string $systemTimeZone = null): TimeZones
    {
        $resolver = new UserTimeZoneResolver(null);
        if (null !== $userTimeZone) {
            $resolver = new MockUserTimeZoneResolver($resolver);
            $resolver->mock(TimeZones::create($userTimeZone));
        }

        return new TimeZones($appTimeZone ?? TimeConfiguration::get()->appTimeZone, $resolver, $systemTimeZone ?? TimeConfiguration::current()->systemTimeZone ?? 'UTC');
    }

    /**
     * $clock: by default Symfony's global clock, which ClockSensitiveTrait::mockTime() moves (without symfony/clock,
     * the system clock).
     *
     * @throws LogicException when the zone is not given and no configuration was read
     */
    public static function createAppCalendar(?string $appTimeZone = null, ?ClockInterface $clock = null): AppCalendar
    {
        return new AppCalendar(self::createTimeZones($appTimeZone), $clock ?? (class_exists(Clock::class) ? new Clock() : new NativeClock()));
    }

    /**
     * @param array<string, string|array<string, string>>|null $formats the formats of the configuration, by name; none without a configuration
     *
     * @throws LogicException when the app zone or the locale is not given and no configuration was read
     */
    public static function createDateFormatter(?string $appTimeZone = null, ?string $locale = null, ?array $formats = null, ?string $userTimeZone = null): DateFormatter
    {
        return new DateFormatter(self::createTimeZones($appTimeZone, $userTimeZone), $locale ?? TimeConfiguration::get()->getLocale(), $formats ?? TimeConfiguration::current()->formats ?? []);
    }
}
