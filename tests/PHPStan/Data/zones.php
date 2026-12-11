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

namespace Silarhi\TimeBundle\Tests\PHPStan\Data;

use DateTimeZone;
use IntlDateFormatter;
use Silarhi\TimeBundle\Zone\TimeZones;

function zones(string $zone, TimeZones $timeZones): void
{
    new DateTimeZone('Europe/Paris');
    new DateTimeZone('UTC');
    new DateTimeZone($zone);
    new DateTimeZone(TimeZones::SYSTEM);
    date_default_timezone_set('UTC');
    date_default_timezone_set($zone);
    new IntlDateFormatter('fr', IntlDateFormatter::NONE, IntlDateFormatter::NONE);
    new IntlDateFormatter('fr', IntlDateFormatter::NONE, IntlDateFormatter::NONE, null, null, 'dd/MM/y');
    new IntlDateFormatter('fr', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $timeZones->app());
    new IntlDateFormatter('fr', pattern: 'dd/MM/y', timezone: $timeZones->user());
    new IntlDateFormatter('fr', pattern: 'dd/MM/y');
    IntlDateFormatter::create('fr', IntlDateFormatter::NONE, IntlDateFormatter::NONE);
    IntlDateFormatter::create('fr', IntlDateFormatter::NONE, IntlDateFormatter::NONE, $zone);
    datefmt_create('fr', IntlDateFormatter::NONE, IntlDateFormatter::NONE);
    IntlDateFormatter::create(...);
    $class = IntlDateFormatter::class;
    new $class('fr');
}
