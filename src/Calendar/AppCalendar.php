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
use LogicException;
use Psr\Clock\ClockInterface;
use Silarhi\TimeBundle\Zone\TimeZones;

/**
 * Between instants and the days of the app zone. A calendar value is a day without time: midnight in PHP's zone, as
 * Doctrine's date_immutable gives it, never converted to another zone.
 */
final class AppCalendar
{
    private static ?self $default = null;

    public function __construct(
        private readonly TimeZones $timeZones,
        private readonly ClockInterface $clock,
    ) {
    }

    /**
     * The calendar of the app where nothing is injected (an entity, an enum, a static helper), as Clock::get() gives
     * now: the service of the kernel, set when it boots.
     *
     * @throws LogicException without a kernel booted nor a calendar set
     */
    public static function get(): self
    {
        return self::$default ?? throw new LogicException('No AppCalendar: boot a kernel with the Time Bundle, or set one with AppCalendar::set().');
    }

    /**
     * null forgets it. Returns the calendar it replaces, which the kernel gives back when it shuts down.
     */
    public static function set(?self $calendar): ?self
    {
        $previous = self::$default;
        self::$default = $calendar;

        return $previous;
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
