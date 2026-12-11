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

namespace Silarhi\TimeBundle\Twig;

use DateTimeImmutable;
use DateTimeInterface;

use function is_int;

use Override;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * The dates of the templates, by kind: app_* for what a rule of the app dates, user_* for when something happened,
 * calendar_format_date for a day without time, iso_date and iso_datetime for a machine. A template names no zone, and in the usual
 * case no format; a user_* filter takes the user to read for (`user: recipient`, in an email). A string is a date as
 * PHP reads it (a day "2026-12-11", an ATOM date of a JSON column), an int a Unix timestamp in UTC (a day of a YAML
 * file); null gives an empty string.
 */
final class TimeExtension extends AbstractExtension
{
    public function __construct(
        private readonly DateFormatter $formatter,
        private readonly AppCalendar $calendar,
    ) {
    }

    #[Override]
    public function getFilters(): array
    {
        return [
            new TwigFilter('app_format_date', $this->appFormatDate(...)),
            new TwigFilter('app_format_datetime', $this->appFormatDatetime(...)),
            new TwigFilter('app_format_time', $this->appFormatTime(...)),
            new TwigFilter('user_format_date', $this->userFormatDate(...)),
            new TwigFilter('user_format_datetime', $this->userFormatDatetime(...)),
            new TwigFilter('user_format_time', $this->userFormatTime(...)),
            new TwigFilter('calendar_format_date', $this->calendarFormatDate(...)),
            new TwigFilter('iso_date', $this->isoDate(...)),
            new TwigFilter('iso_datetime', $this->isoDatetime(...)),
        ];
    }

    #[Override]
    public function getFunctions(): array
    {
        return [
            new TwigFunction('app_today', $this->calendar->today(...)),
        ];
    }

    public function appFormatDate(DateTimeInterface|string|int|null $date, string $format = DateFormatter::DATE): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? $this->formatter->appDate($date, $format) : '';
    }

    public function appFormatDatetime(DateTimeInterface|string|int|null $date, string $format = DateFormatter::DATE_TIME): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? $this->formatter->appDateTime($date, $format) : '';
    }

    public function appFormatTime(DateTimeInterface|string|int|null $date, string $format = DateFormatter::TIME): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? $this->formatter->appTime($date, $format) : '';
    }

    public function userFormatDate(DateTimeInterface|string|int|null $date, string $format = DateFormatter::DATE, ?UserTimeZoneAwareInterface $user = null): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? ($user instanceof UserTimeZoneAwareInterface ? $this->formatter->userDateFor($date, $user, $format) : $this->formatter->userDate($date, $format)) : '';
    }

    public function userFormatDatetime(DateTimeInterface|string|int|null $date, string $format = DateFormatter::DATE_TIME, ?UserTimeZoneAwareInterface $user = null): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? ($user instanceof UserTimeZoneAwareInterface ? $this->formatter->userDateTimeFor($date, $user, $format) : $this->formatter->userDateTime($date, $format)) : '';
    }

    public function userFormatTime(DateTimeInterface|string|int|null $date, string $format = DateFormatter::TIME, ?UserTimeZoneAwareInterface $user = null): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? ($user instanceof UserTimeZoneAwareInterface ? $this->formatter->userTimeFor($date, $user, $format) : $this->formatter->userTime($date, $format)) : '';
    }

    public function calendarFormatDate(DateTimeInterface|string|int|null $date, string $format = DateFormatter::DATE): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? $this->formatter->calendarDate($date, $format) : '';
    }

    public function isoDate(DateTimeInterface|string|int|null $date): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? $this->formatter->isoDate($date) : '';
    }

    public function isoDatetime(DateTimeInterface|string|int|null $date): string
    {
        return ($date = $this->toDate($date)) instanceof DateTimeInterface ? $this->formatter->isoDateTime($date) : '';
    }

    private function toDate(DateTimeInterface|string|int|null $date): ?DateTimeInterface
    {
        return match (true) {
            $date instanceof DateTimeInterface => $date,
            is_int($date) => new DateTimeImmutable('@' . $date),
            null === $date, '' === $date => null,
            default => new DateTimeImmutable($date),
        };
    }
}
