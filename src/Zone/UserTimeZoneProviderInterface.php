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

namespace Silarhi\TimeBundle\Zone;

use DateTimeZone;

/**
 * The zone of the person reading: the user of the request, a preference of theirs or of their organization. Null when
 * unknown: they read in the app zone.
 */
interface UserTimeZoneProviderInterface
{
    public function getTimeZone(): ?DateTimeZone;
}
