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
use Silarhi\TimeBundle\Calendar\SystemClock;
use Silarhi\TimeBundle\DependencyInjection\SystemClockPass;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\DependencyInjection\ContainerBuilder;

#[Group('bundle')]
final class SystemClockPassTest extends TestCase
{
    public function testTheClockOfTheAppIsKept(): void
    {
        $container = $this->container();
        $container->register('clock', NativeClock::class);

        (new SystemClockPass())->process($container);

        self::assertSame('clock', (string) $container->getAlias(SystemClockPass::CLOCK));
    }

    public function testWithoutOneTheSystemClock(): void
    {
        $container = $this->container();

        (new SystemClockPass())->process($container);

        self::assertFalse($container->hasAlias(SystemClockPass::CLOCK));
        self::assertSame(SystemClock::class, $container->getDefinition(SystemClockPass::CLOCK)->getClass());
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setAlias(SystemClockPass::CLOCK, 'clock');

        return $container;
    }
}
