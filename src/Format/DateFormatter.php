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

namespace Silarhi\TimeBundle\Format;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use IntlDateFormatter;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;

/**
 * The only place that writes a date for a person, in ICU patterns: app* for what a rule of the app dates, user* for
 * when something happened (user*() for the reader of the request, user*For() for a given user), calendar* for a day
 * without time, formatted as it is. The default patterns come from the bundle's configuration.
 */
final class DateFormatter
{
    public const DATE = 'date';
    public const DATE_TIME = 'date_time';
    public const TIME = 'time';
    /** "15 novembre 2026", and "1er novembre 2026" in French */
    public const LONG = 'long';

    public const DEFAULT_PATTERNS = [
        self::DATE => 'dd/MM/y',
        self::DATE_TIME => 'dd/MM/y HH:mm',
        self::TIME => 'HH:mm',
        self::LONG => 'd MMMM y',
    ];

    /** @var array<string, IntlDateFormatter> by zone and pattern */
    private array $formatters = [];

    /**
     * @param array<string, string> $patterns the ICU pattern of each format name, added to DEFAULT_PATTERNS
     */
    public function __construct(
        private readonly TimeZones $timeZones,
        private readonly string $locale,
        private readonly array $patterns = [],
    ) {
    }

    /** $format: a format name (DATE, DATE_TIME, TIME, LONG or one of the configuration), else an ICU pattern */
    public function appDate(DateTimeInterface $date, string $format = self::DATE): string
    {
        return $this->format($date, $this->timeZones->app(), $format);
    }

    public function appDateTime(DateTimeInterface $date, string $format = self::DATE_TIME): string
    {
        return $this->format($date, $this->timeZones->app(), $format);
    }

    public function appTime(DateTimeInterface $date, string $format = self::TIME): string
    {
        return $this->format($date, $this->timeZones->app(), $format);
    }

    public function userDate(DateTimeInterface $date, string $format = self::DATE): string
    {
        return $this->format($date, $this->timeZones->user(), $format);
    }

    /** In the zone of $user, such as the recipient of an email */
    public function userDateFor(DateTimeInterface $date, UserTimeZoneAwareInterface $user, string $format = self::DATE): string
    {
        return $this->format($date, $this->timeZones->forUser($user), $format);
    }

    public function userDateTime(DateTimeInterface $date, string $format = self::DATE_TIME): string
    {
        return $this->format($date, $this->timeZones->user(), $format);
    }

    /** In the zone of $user, such as the recipient of an email */
    public function userDateTimeFor(DateTimeInterface $date, UserTimeZoneAwareInterface $user, string $format = self::DATE_TIME): string
    {
        return $this->format($date, $this->timeZones->forUser($user), $format);
    }

    public function userTime(DateTimeInterface $date, string $format = self::TIME): string
    {
        return $this->format($date, $this->timeZones->user(), $format);
    }

    /** In the zone of $user, such as the recipient of an email */
    public function userTimeFor(DateTimeInterface $date, UserTimeZoneAwareInterface $user, string $format = self::TIME): string
    {
        return $this->format($date, $this->timeZones->forUser($user), $format);
    }

    /** A day without time, in its own zone: never converted */
    public function calendarDate(DateTimeInterface $date, string $format = self::DATE): string
    {
        return $this->format($date, $date->getTimezone(), $format);
    }

    /** A day without time for a machine, never converted: "2026-12-11", for a datetime attribute or a payload */
    public function isoDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d');
    }

    /** RFC 3339 in UTC, for a machine: "2026-12-11T09:30:00Z" */
    public function isoDateTime(DateTimeInterface $date): string
    {
        return DateTimeImmutable::createFromInterface($date)->setTimezone($this->timeZones->system())->format('Y-m-d\TH:i:sp');
    }

    private function format(DateTimeInterface $date, DateTimeZone $zone, string $format): string
    {
        $pattern = $this->patterns[$format] ?? self::DEFAULT_PATTERNS[$format] ?? $format;
        // French writes the first day of a month as an ordinal, which ICU has no pattern for
        if (self::LONG === $format && str_starts_with($this->locale, 'fr') && '1' === DateTimeImmutable::createFromInterface($date)->setTimezone($zone)->format('j')) {
            return '1er ' . $this->formatPattern($date, $zone, (string) preg_replace('/^d+\s*/', '', $pattern));
        }

        return $this->formatPattern($date, $zone, $pattern);
    }

    private function formatPattern(DateTimeInterface $date, DateTimeZone $zone, string $pattern): string
    {
        // An IntlDateFormatter costs twenty times its format(): one per zone and pattern, kept for the next dates
        $formatter = $this->formatters[$zone->getName() . "\0" . $pattern] ??= new IntlDateFormatter($this->locale, IntlDateFormatter::NONE, IntlDateFormatter::NONE, $zone, IntlDateFormatter::GREGORIAN, $pattern);

        return (string) $formatter->format($date);
    }
}
