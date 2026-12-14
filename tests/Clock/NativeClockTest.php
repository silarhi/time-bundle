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

namespace Silarhi\TimeBundle\Tests\Clock;

use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Clock\NativeClock;
use Symfony\Component\Clock\NativeClock as SymfonyNativeClock;

final class NativeClockTest extends TestCase
{
    public function testItReadsTheSystemClock(): void
    {
        $before = (new SymfonyNativeClock())->now();
        $now = (new NativeClock())->now();

        self::assertGreaterThanOrEqual($before, $now);
        self::assertLessThanOrEqual((new SymfonyNativeClock())->now(), $now);
    }
}
