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

namespace Silarhi\TimeBundle\Zone;

use DateTimeZone;
use Exception;
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;

/**
 * The only place that names a zone. System: storage, logs, what a machine reads (UTC unless configured). App: the rules
 * of the app (a day, a period, a deadline, a cron). User: what a person reads, the zone the resolver gives, else the app
 * zone.
 */
final readonly class TimeZones
{
    private DateTimeZone $app;

    private DateTimeZone $system;

    /**
     * @throws InvalidTimeZoneException when $appTimeZone or $systemTimeZone is not a zone PHP knows
     */
    public function __construct(
        string $appTimeZone,
        private UserTimeZoneResolverInterface $userTimeZoneResolver,
        string $systemTimeZone = 'UTC',
    ) {
        $this->app = self::create($appTimeZone);
        $this->system = self::create($systemTimeZone);
    }

    /**
     * A zone from its identifier, or an exception: never a silent fallback.
     *
     * @throws InvalidTimeZoneException
     */
    public static function create(string $zone, ?UserTimeZoneAwareInterface $user = null): DateTimeZone
    {
        try {
            return new DateTimeZone($zone);
        } catch (Exception $exception) {
            throw InvalidTimeZoneException::unknown($zone, $user, $exception);
        }
    }

    public function system(): DateTimeZone
    {
        return $this->system;
    }

    public function app(): DateTimeZone
    {
        return $this->app;
    }

    /**
     * The zone of the reader of the current request; the app zone when they have none.
     *
     * @throws InvalidTimeZoneException when the reader has a zone PHP does not know
     */
    public function user(): DateTimeZone
    {
        return $this->userTimeZoneResolver->resolve() ?? $this->app;
    }

    /**
     * The zone $user reads in, such as the recipient of an email; the app zone when they have none.
     *
     * @throws InvalidTimeZoneException when the user has a zone PHP does not know
     */
    public function forUser(UserTimeZoneAwareInterface $user): DateTimeZone
    {
        return $this->userTimeZoneResolver->resolveForUser($user) ?? $this->app;
    }
}
