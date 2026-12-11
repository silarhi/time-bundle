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

namespace Silarhi\TimeBundle\Calendar;

use DateTimeImmutable;
use DateTimeInterface;
use Psr\Clock\ClockInterface;
use Silarhi\TimeBundle\Zone\TimeZones;

/**
 * Between instants and the days of the app zone. A calendar value is a day without time: midnight in PHP's zone, as
 * Doctrine's date_immutable gives it, never converted to another zone.
 */
final readonly class AppCalendar
{
    public function __construct(
        private TimeZones $timeZones,
        private ClockInterface $clock,
    ) {
    }

    /** The calendar value of the current day of the app */
    public function today(): DateTimeImmutable
    {
        return $this->dayOf($this->clock->now());
    }

    /** The calendar value of the day of the app $instant falls on */
    public function dayOf(DateTimeInterface $instant): DateTimeImmutable
    {
        return new DateTimeImmutable(DateTimeImmutable::createFromInterface($instant)->setTimezone($this->timeZones->app())->format('Y-m-d'));
    }

    /** The instant the day $day of the app starts at */
    public function startOfDay(DateTimeInterface $day): DateTimeImmutable
    {
        return new DateTimeImmutable($day->format('Y-m-d'), $this->timeZones->app());
    }

    /** The instant the day $day of the app ends at: the start of the next one, excluded */
    public function endOfDay(DateTimeInterface $day): DateTimeImmutable
    {
        return $this->startOfDay($day)->modify('+1 day');
    }
}
