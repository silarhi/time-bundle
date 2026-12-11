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
use function date_default_timezone_set;

use LogicException;
use Override;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\Clock;

/**
 * PHP's zone for the whole run (parameter "timezone"), and the #[WithTimeZone] of each test:
 *
 *     <extensions>
 *         <bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension">
 *             <parameter name="timezone" value="Pacific/Kiritimati"/>
 *         </bootstrap>
 *     </extensions>
 */
final class TimeZoneExtension implements Extension
{
    #[Override]
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        // PHPUnit calls it before it collects coverage
        $facade->registerSubscribers(...self::subscribers($parameters)); // @codeCoverageIgnore
    }

    /**
     * Sets the zone of the run, and gives the subscribers of #[WithTimeZone].
     *
     * @return array{ApplyTimeZoneSubscriber, RestoreTimeZoneSubscriber}
     *
     * @internal
     */
    public static function subscribers(ParameterCollection $parameters): array
    {
        if ($parameters->has('timezone')) {
            date_default_timezone_set(TimeZones::create($parameters->get('timezone'))->getName());
        }

        $switcher = new TimeZoneSwitcher($parameters->has('app_timezone') ? self::calendar($parameters->get('app_timezone')) : null);

        return [new ApplyTimeZoneSubscriber($switcher), new RestoreTimeZoneSubscriber($switcher)];
    }

    /** On Symfony's global clock, so that ClockSensitiveTrait::mockTime() moves its days too */
    private static function calendar(string $appTimeZone): AppCalendar
    {
        if (!class_exists(Clock::class)) {
            throw new LogicException('The app_timezone parameter of TimeZoneExtension needs symfony/clock.');
        }

        return new AppCalendar(new TimeZones($appTimeZone, new UserTimeZoneResolver(null)), new Clock());
    }
}
