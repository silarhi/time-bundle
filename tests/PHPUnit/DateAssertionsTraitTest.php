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

namespace Silarhi\TimeBundle\Tests\PHPUnit;

use DateTimeImmutable;
use DateTimeZone;
use PHPUnit\Framework\AssertionFailedError;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\PHPUnit\DateAssertionsTrait;

final class DateAssertionsTraitTest extends TestCase
{
    use DateAssertionsTrait;

    public function testTheSameInstantInAnyZone(): void
    {
        self::assertSameInstant('2026-12-11 10:30:00 Europe/Paris', new DateTimeImmutable('2026-12-11 09:30:00 UTC'));
        self::assertSameInstant(new DateTimeImmutable('2026-12-11 04:30:00', new DateTimeZone('America/New_York')), new DateTimeImmutable('2026-12-11 09:30:00 UTC'));
    }

    public function testAnotherInstantFailsInUtc(): void
    {
        $this->expectException(AssertionFailedError::class);
        $this->expectExceptionMessage('Failed asserting that two strings are identical.');

        self::assertSameInstant('2026-12-11 10:30:00 Europe/Paris', new DateTimeImmutable('2026-12-11 10:30:00 UTC'));
    }

    public function testACalendarDate(): void
    {
        self::assertCalendarDate('2026-12-11', new DateTimeImmutable('2026-12-11', new DateTimeZone('Pacific/Kiritimati')));
    }

    public function testAnInstantIsNotACalendarDate(): void
    {
        $this->expectException(AssertionFailedError::class);

        self::assertCalendarDate('2026-12-11', new DateTimeImmutable('2026-12-11 01:00:00 UTC'), 'not a day');
    }
}
