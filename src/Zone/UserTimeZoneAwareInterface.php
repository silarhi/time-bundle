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

/**
 * A user who may have a time zone of their own: the dates they read are shown in it. Null, or an identifier PHP does
 * not know, falls back on the app zone.
 */
interface UserTimeZoneAwareInterface
{
    /** A time zone identifier ("Europe/Berlin"), or null */
    public function getTimeZone(): ?string;
}
