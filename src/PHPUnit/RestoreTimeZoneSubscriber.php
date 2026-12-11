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
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\FinishedSubscriber;

/**
 * @internal
 */
final readonly class RestoreTimeZoneSubscriber implements FinishedSubscriber
{
    public function __construct(
        private TimeZoneSwitcher $switcher,
    ) {
    }

    #[Override]
    public function notify(Finished $event): void
    {
        $this->switcher->restore();
    }
}
