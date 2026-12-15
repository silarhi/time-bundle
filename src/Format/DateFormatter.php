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
use IntlDatePatternGenerator;

use function is_array;
use function is_string;

use Locale;
use Override;
use Silarhi\TimeBundle\Exception\InvalidFormatException;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Symfony\Contracts\Translation\LocaleAwareInterface;

/**
 * The only place that writes a date for a person, in ICU patterns: app* for what a rule of the app dates, user* for
 * when something happened (user*() for the reader of the request, user*For() for a given user), calendar* for a day
 * without time, formatted as it is. The locale follows the request and the LocaleSwitcher (kernel.locale_aware).
 *
 * A format of the configuration is an ICU pattern, written as it is in every locale, or a map of ICU patterns by
 * locale ("fr_CA", then "fr") and of a "skeleton" for the other locales, which ICU writes in the order of each one.
 */
final class DateFormatter implements LocaleAwareInterface
{
    public const DATE = 'date';
    public const DATE_TIME = 'date_time';
    public const TIME = 'time';
    /** "15 novembre 2026", and "1er novembre 2026" in French */
    public const LONG = 'long';

    /** The key of a format that holds its skeleton, next to its patterns by locale */
    public const SKELETON = 'skeleton';

    /**
     * ICU skeletons, written in the order of the locale: "11/12/2026 10:30" in fr, "12/11/2026, 10:30 AM" in en,
     * "11.12.2026, 10:30" in de
     */
    public const DEFAULT_SKELETONS = [
        self::DATE => 'ddMMy',
        self::DATE_TIME => 'ddMMyjjmm',
        self::TIME => 'jjmm',
        self::LONG => 'dMMMMy',
    ];

    /** @var array<string, IntlDateFormatter> by locale, zone and pattern */
    private array $formatters = [];

    /** @var array<string, string|array<string, string>> by name: a pattern, or patterns by locale and a skeleton */
    private readonly array $formats;

    /** @var array<string, string> the pattern of each format, by locale */
    private array $localePatterns = [];

    /**
     * @param string                                      $locale  until the request or the LocaleSwitcher sets one
     * @param array<string, string|array<string, string>> $formats by name, added to or replacing the
     *                                                             DEFAULT_SKELETONS (isFormat())
     */
    public function __construct(
        private readonly TimeZones $timeZones,
        private string $locale,
        array $formats = [],
    ) {
        $all = [];
        foreach (self::DEFAULT_SKELETONS as $name => $skeleton) {
            $all[$name] = [self::SKELETON => $skeleton];
        }

        foreach ($formats as $name => $format) {
            if (is_string($format)) {
                $all[$name] = $format;
                continue;
            }

            $patterns = [];
            foreach ($format as $key => $pattern) {
                $patterns[self::SKELETON === $key ? $key : Locale::canonicalize($key)] = $pattern;
            }

            // A default name keeps its skeleton for the locales the format does not list
            $all[$name] = $patterns + (isset(self::DEFAULT_SKELETONS[$name]) ? [self::SKELETON => self::DEFAULT_SKELETONS[$name]] : []);
        }

        $this->formats = $all;
    }

    /**
     * A format of the configuration: an ICU pattern, or a map of ICU patterns by locale and of a skeleton.
     *
     * @phpstan-assert-if-true non-empty-string|non-empty-array<string, non-empty-string> $format
     */
    public static function isFormat(mixed $format): bool
    {
        if (is_string($format)) {
            return '' !== $format;
        }

        if (!is_array($format) || [] === $format) {
            return false;
        }

        foreach ($format as $key => $pattern) {
            if (!is_string($key) || !is_string($pattern) || '' === $pattern) {
                return false;
            }
        }

        return true;
    }

    #[Override]
    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    #[Override]
    public function getLocale(): string
    {
        return $this->locale;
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
        $pattern = $this->getPattern($format);
        // French writes the first day of a month as an ordinal, which ICU has no pattern for
        if (self::LONG === $format && str_starts_with($this->locale, 'fr') && '1' === DateTimeImmutable::createFromInterface($date)->setTimezone($zone)->format('j')) {
            return '1er ' . $this->formatPattern($date, $zone, (string) preg_replace('/^d+\s*/', '', $pattern));
        }

        return $this->formatPattern($date, $zone, $pattern);
    }

    private function getPattern(string $format): string
    {
        // Not a name: an ICU pattern
        $patterns = $this->formats[$format] ?? $format;
        if (is_string($patterns)) {
            return $patterns;
        }

        return $this->localePatterns[$this->locale . "\0" . $format] ??= $this->findLocalePattern($format, $patterns);
    }

    /**
     * @param array<string, string> $patterns
     *
     * @throws InvalidFormatException when the format has no pattern for the locale and no skeleton
     */
    private function findLocalePattern(string $format, array $patterns): string
    {
        // The pattern of "fr_CA", else of "fr"
        $locale = Locale::canonicalize($this->locale);
        while (true) {
            if (isset($patterns[$locale])) {
                return $patterns[$locale];
            }

            $end = strrpos($locale, '_');
            if (false === $end) {
                break;
            }

            $locale = substr($locale, 0, $end);
        }

        if (!isset($patterns[self::SKELETON])) {
            throw InvalidFormatException::noPatternFor($format, $this->locale);
        }

        return (string) (new IntlDatePatternGenerator($this->locale))->getBestPattern($patterns[self::SKELETON]);
    }

    private function formatPattern(DateTimeInterface $date, DateTimeZone $zone, string $pattern): string
    {
        // An IntlDateFormatter costs twenty times its format(): one per locale, zone and pattern, kept for the next dates
        $formatter = $this->formatters[$this->locale . "\0" . $zone->getName() . "\0" . $pattern] ??= new IntlDateFormatter($this->locale, IntlDateFormatter::NONE, IntlDateFormatter::NONE, $zone, IntlDateFormatter::GREGORIAN, $pattern);

        return (string) $formatter->format($date);
    }
}
