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

namespace Silarhi\TimeBundle\PHPUnit;

use LogicException;
use Silarhi\TimeBundle\Zone\TimeZones;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * For a KernelTestCase or a WebTestCase: the zone every user reads in, for the rest of the test.
 *
 * @phpstan-require-extends KernelTestCase
 */
trait UserTimeZoneSensitiveTrait
{
    /** $zone: a time zone identifier, or null for none: the app zone */
    public static function mockUserTimeZone(?string $zone): void
    {
        $container = static::getContainer();
        $resolver = $container->has(MockUserTimeZoneResolver::class) ? $container->get(MockUserTimeZoneResolver::class) : null;
        if (!$resolver instanceof MockUserTimeZoneResolver) {
            throw new LogicException('mockUserTimeZone() needs the Time Bundle in a kernel with the test environment of the framework (framework.test: true).');
        }

        $resolver->mock(null !== $zone ? TimeZones::create($zone) : null);
    }
}
