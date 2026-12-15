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

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

use function is_string;

use PHPUnit\Framework\Assert;

/**
 * Assertions on the two kinds of values a date holds: an instant, whatever its zone, and a calendar value, a day without
 * time never converted.
 */
trait DateAssertionsTrait
{
    /**
     * The same moment, whatever the zones: compared, and shown on failure, in UTC.
     *
     * $expected: a date, or a string PHP reads ("2026-12-11 10:30 Europe/Paris")
     */
    public static function assertSameInstant(DateTimeInterface|string $expected, DateTimeInterface $actual, string $message = ''): void
    {
        // A fixed zone to compare and show both, not the system zone of an app
        $utc = new DateTimeZone('UTC'); // @phpstan-ignore silarhiTime.zoneName
        $expected = is_string($expected) ? new DateTimeImmutable($expected) : $expected;

        Assert::assertSame(
            DateTimeImmutable::createFromInterface($expected)->setTimezone($utc)->format('Y-m-d\TH:i:s.up'),
            DateTimeImmutable::createFromInterface($actual)->setTimezone($utc)->format('Y-m-d\TH:i:s.up'),
            $message,
        );
    }

    /**
     * A day without time: midnight of $expected ("2026-12-11") in its own zone, never converted.
     */
    public static function assertCalendarDate(string $expected, DateTimeInterface $actual, string $message = ''): void
    {
        Assert::assertSame($expected . ' 00:00:00.000000', $actual->format('Y-m-d H:i:s.u'), $message);
    }
}
