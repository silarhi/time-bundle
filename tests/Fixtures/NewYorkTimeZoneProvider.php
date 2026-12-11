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

namespace Silarhi\TimeBundle\Tests\Fixtures;

use DateTimeZone;
use Override;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Silarhi\TimeBundle\Zone\UserTimeZoneProviderInterface;

final class NewYorkTimeZoneProvider implements UserTimeZoneProviderInterface
{
    #[Override]
    public function getTimeZone(): DateTimeZone
    {
        return new DateTimeZone('America/New_York');
    }

    #[Override]
    public function getTimeZoneForUser(UserTimeZoneAwareInterface $user): DateTimeZone
    {
        return $this->getTimeZone();
    }
}
