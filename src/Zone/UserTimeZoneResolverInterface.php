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
 * The zone a person reads in. Null when the person has none: they read in the app zone. A zone that is set but wrong
 * throws an InvalidTimeZoneException instead of falling back.
 */
interface UserTimeZoneResolverInterface
{
    /** The zone of the reader of the current request; null without a logged-in user who has one */
    public function resolve(): ?DateTimeZone;

    /** The zone of a given user, such as the recipient of an email, rendered without their request */
    public function resolveForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone;
}
