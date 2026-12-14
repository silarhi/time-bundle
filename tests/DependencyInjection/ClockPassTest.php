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

namespace Silarhi\TimeBundle\Tests\DependencyInjection;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Clock\NativeClock;
use Silarhi\TimeBundle\DependencyInjection\ClockPass;
use Symfony\Component\Clock\Clock;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[Group('bundle')]
final class ClockPassTest extends TestCase
{
    public function testTheClockOfTheAppWins(): void
    {
        $container = $this->container();
        $container->register('clock', Clock::class);

        (new ClockPass())->process($container);

        self::assertSame('clock', (string) $container->getAlias(ClockPass::CLOCK));
    }

    public function testWithoutOneTheSystemClock(): void
    {
        $container = $this->container();

        (new ClockPass())->process($container);

        self::assertSame(NativeClock::class, $container->getDefinition(ClockPass::CLOCK)->getClass());
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register(ClockPass::CLOCK, NativeClock::class);

        return $container;
    }
}
