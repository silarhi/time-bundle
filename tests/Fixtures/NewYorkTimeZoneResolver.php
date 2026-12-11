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
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;

final class NewYorkTimeZoneResolver implements UserTimeZoneResolverInterface
{
    #[Override]
    public function resolve(): DateTimeZone
    {
        return new DateTimeZone('America/New_York');
    }

    #[Override]
    public function resolveForUser(UserTimeZoneAwareInterface $user): DateTimeZone
    {
        return $this->resolve();
    }
}
