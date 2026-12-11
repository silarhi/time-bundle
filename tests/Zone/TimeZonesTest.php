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

use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneProviderInterface;

final class TimeZonesTest extends TestCase
{
    public function testAPersonReadsInTheAppZoneByDefault(): void
    {
        $zones = new TimeZones('Europe/Paris');

        self::assertSame('UTC', $zones->system()->getName());
        self::assertSame('Europe/Paris', $zones->app()->getName());
        self::assertSame('Europe/Paris', $zones->forUser()->getName());
    }

    public function testAProviderGivesTheZoneOfThePersonReading(): void
    {
        $zones = new TimeZones('Europe/Paris', $this->provider(new DateTimeZone('Europe/Berlin')));

        self::assertSame('Europe/Berlin', $zones->forUser()->getName());
        self::assertSame('Europe/Paris', $zones->app()->getName());
    }

    public function testAnUnknownZoneFallsBackOnTheAppZone(): void
    {
        self::assertSame('Europe/Paris', (new TimeZones('Europe/Paris', $this->provider(null)))->forUser()->getName());
    }

    private function provider(?DateTimeZone $zone): UserTimeZoneProviderInterface
    {
        return new class($zone) implements UserTimeZoneProviderInterface {
            public function __construct(private readonly ?DateTimeZone $zone)
            {
            }

            public function getTimeZone(): ?DateTimeZone
            {
                return $this->zone;
            }
        };
    }
}
