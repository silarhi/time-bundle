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

/**
 * The only place that names a zone. System: storage, logs, what a machine reads. App: the rules of the app (a day, a
 * period, a deadline, a cron). User: what a person reads, the app zone until a provider knows better.
 */
final readonly class TimeZones
{
    public const string SYSTEM = 'UTC';

    public function __construct(
        private string $appTimeZone,
        private ?UserTimeZoneProviderInterface $userTimeZoneProvider = null,
    ) {
    }

    public function system(): DateTimeZone
    {
        return new DateTimeZone(self::SYSTEM);
    }

    public function app(): DateTimeZone
    {
        return new DateTimeZone($this->appTimeZone);
    }

    public function forUser(): DateTimeZone
    {
        return $this->userTimeZoneProvider?->getTimeZone() ?? $this->app();
    }
}
