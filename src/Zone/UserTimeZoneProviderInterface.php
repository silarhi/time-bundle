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
 * The zone of the person reading. Null when unknown: they read in the app zone.
 */
interface UserTimeZoneProviderInterface
{
    /** The zone of the reader of the current request */
    public function getTimeZone(): ?DateTimeZone;

    /** The zone of a given user, such as the recipient of an email, rendered without a request */
    public function getTimeZoneForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone;
}
