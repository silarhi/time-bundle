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

use DateTime;
use DateTimeImmutable;

function clock(string $day, int $timestamp): void
{
    new DateTimeImmutable();
    new DateTime('now');
    new DateTimeImmutable('today');
    new DateTime('-90 days');
    new DateTimeImmutable('2026-12-11 10:00 UTC');
    new DateTimeImmutable($day);
    new DateTimeImmutable('@' . $timestamp);
    time();
    date('Y');
    mktime(0, 0, 0, 1, 1, 2027);
    strtotime('+1 day');
    gmdate('Y');
    gmdate('Y', $timestamp);
    date_create();
    date_create_immutable('2026-12-11');
    $now = 'time';
    $now();
    checkdate(1, 1, 2027);
    $class = DateTimeImmutable::class;
    new $class();
}
