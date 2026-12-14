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

namespace Silarhi\TimeBundle\DependencyInjection;

use Override;
use Silarhi\TimeBundle\Calendar\SystemClock;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * The clock of AppCalendar is the clock service of the app; without one (symfony/clock is not installed), the system
 * clock.
 */
final class SystemClockPass implements CompilerPassInterface
{
    public const CLOCK = '.silarhi_time.clock';

    #[Override]
    public function process(ContainerBuilder $container): void
    {
        if ($container->has('clock')) {
            return;
        }

        $container->register(self::CLOCK, SystemClock::class);
    }
}
