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

use Override;
use PHPUnit\Event\Code\TestMethod;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Event\Test\PreparationStartedSubscriber;

/**
 * @internal
 */
final readonly class ApplyTimeZoneSubscriber implements PreparationStartedSubscriber
{
    public function __construct(
        private TimeZoneSwitcher $switcher,
    ) {
    }

    #[Override]
    public function notify(PreparationStarted $event): void
    {
        $test = $event->test();
        if ($test instanceof TestMethod) {
            $this->switcher->apply($test->className(), $test->methodName());
        }
    }
}
