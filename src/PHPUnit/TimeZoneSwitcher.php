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

use function date_default_timezone_get;
use function date_default_timezone_set;
use function method_exists;

use ReflectionClass;
use ReflectionMethod;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Zone\TimeZones;

/**
 * Sets PHP's zone of a test from its #[WithTimeZone], and puts the previous one back after it.
 *
 * @internal
 */
final class TimeZoneSwitcher
{
    private ?string $previous = null;

    /** $calendar: the AppCalendar::get() of each test, until a kernel boots, when app_timezone is set */
    public function __construct(
        private readonly ?AppCalendar $calendar = null,
    ) {
    }

    /**
     * @param class-string $class
     */
    public function apply(string $class, string $method): void
    {
        if ($this->calendar instanceof AppCalendar) {
            AppCalendar::set($this->calendar);
        }

        $attribute = (method_exists($class, $method) ? (new ReflectionMethod($class, $method))->getAttributes(WithTimeZone::class) : [])[0]
            ?? (new ReflectionClass($class))->getAttributes(WithTimeZone::class)[0]
            ?? null;
        if (null === $attribute) {
            return;
        }

        $this->previous = date_default_timezone_get();
        date_default_timezone_set(TimeZones::create($attribute->newInstance()->timeZone)->getName());
    }

    public function restore(): void
    {
        if ($this->calendar instanceof AppCalendar) {
            AppCalendar::set(null);
        }

        if (null !== $this->previous) {
            date_default_timezone_set($this->previous);
            $this->previous = null;
        }
    }
}
