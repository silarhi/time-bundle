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

namespace Silarhi\TimeBundle\Tests\Fixtures\PHPUnit;

use function date_default_timezone_get;

use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\PHPUnit\WithTimeZone;

/** Run by TimeZoneExtensionTest, with the extension of phpunit.xml next to it: the zone of the run is Kiritimati */
#[WithTimeZone('Asia/Tokyo')]
final class ZonesTest extends TestCase
{
    public function testTheZoneOfTheClass(): void
    {
        self::assertSame('Asia/Tokyo', date_default_timezone_get());
    }

    #[WithTimeZone('America/New_York')]
    public function testTheZoneOfTheMethod(): void
    {
        self::assertSame('America/New_York', date_default_timezone_get());
    }
}
