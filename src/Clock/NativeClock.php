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

namespace Silarhi\TimeBundle\Clock;

use DateTimeImmutable;
use Override;
use Psr\Clock\ClockInterface;

/**
 * The system clock, in PHP's zone: the clock of the bundle when the app has no "clock" service (symfony/clock not
 * installed). Symfony's clock replaces it as soon as it is there, and with it MockClock and ClockSensitiveTrait.
 */
final class NativeClock implements ClockInterface
{
    #[Override]
    public function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now');
    }
}
