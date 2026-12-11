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

namespace Silarhi\TimeBundle\Tests\Zone;

use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Tests\Fixtures\NewYorkTimeZoneProvider;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\TimeZones;

final class TimeZonesTest extends TestCase
{
    public function testAPersonReadsInTheAppZoneByDefault(): void
    {
        $zones = new TimeZones('Europe/Paris');

        self::assertSame('UTC', $zones->system()->getName());
        self::assertSame('Europe/Paris', $zones->app()->getName());
        self::assertSame('Europe/Paris', $zones->forUser()->getName());
    }

    public function testAUserReadsInTheirOwnZone(): void
    {
        $zones = new TimeZones('Europe/Paris');

        self::assertSame('Europe/Berlin', $zones->forUser(new User('Europe/Berlin'))->getName());
        self::assertSame('Europe/Paris', $zones->forUser(new User(null))->getName());
    }

    public function testAProviderGivesTheZoneOfThePersonReading(): void
    {
        $zones = new TimeZones('Europe/Paris', new NewYorkTimeZoneProvider());

        self::assertSame('America/New_York', $zones->forUser()->getName());
        self::assertSame('America/New_York', $zones->forUser(new User('Europe/Berlin'))->getName());
        self::assertSame('Europe/Paris', $zones->app()->getName());
    }
}
