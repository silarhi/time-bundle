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
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;
use Silarhi\TimeBundle\Tests\Fixtures\NewYorkTimeZoneResolver;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;

final class TimeZonesTest extends TestCase
{
    public function testAPersonReadsInTheAppZoneByDefault(): void
    {
        $zones = new TimeZones('Europe/Paris', new UserTimeZoneResolver(null));

        self::assertSame('UTC', $zones->system()->getName());
        self::assertSame('Europe/Paris', $zones->app()->getName());
        self::assertSame('Europe/Paris', $zones->user()->getName());
    }

    public function testTheSystemZoneOfTheConfiguration(): void
    {
        self::assertSame('Europe/Paris', (new TimeZones('Europe/Paris', new UserTimeZoneResolver(null), 'Europe/Paris'))->system()->getName());
    }

    public function testAnUnknownSystemZoneFailsLoudly(): void
    {
        $this->expectException(InvalidTimeZoneException::class);
        $this->expectExceptionMessage('Unable to read the time zone "Etc/Mars"');

        new TimeZones('Europe/Paris', new UserTimeZoneResolver(null), 'Etc/Mars');
    }

    public function testAUserReadsInTheirOwnZone(): void
    {
        $zones = new TimeZones('Europe/Paris', new UserTimeZoneResolver(null));

        self::assertSame('Europe/Berlin', $zones->forUser(new User('Europe/Berlin'))->getName());
        self::assertSame('Europe/Paris', $zones->forUser(new User(null))->getName());
    }

    public function testAnUnknownAppZoneFailsLoudly(): void
    {
        $this->expectException(InvalidTimeZoneException::class);
        $this->expectExceptionMessage('Unable to read the time zone "Europe/Pariss"');

        new TimeZones('Europe/Pariss', new UserTimeZoneResolver(null));
    }

    public function testAnUnknownUserZoneFailsLoudly(): void
    {
        $this->expectException(InvalidTimeZoneException::class);

        (new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)))->forUser(new User('Mars/Olympus'));
    }

    public function testAResolverGivesTheZoneOfThePersonReading(): void
    {
        $zones = new TimeZones('Europe/Paris', new NewYorkTimeZoneResolver());

        self::assertSame('America/New_York', $zones->user()->getName());
        self::assertSame('America/New_York', $zones->forUser(new User('Europe/Berlin'))->getName());
        self::assertSame('Europe/Paris', $zones->app()->getName());
    }
}
