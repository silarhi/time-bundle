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
use Override;
use Psr\Clock\ClockInterface;

/**
 * The clock of AppCalendar in a kernel without a clock service: symfony/clock is not installed.
 *
 * @internal
 */
final class SystemClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        // @phpstan-ignore silarhiTime.clock (the clock itself)
        return new DateTimeImmutable();
    }
}
