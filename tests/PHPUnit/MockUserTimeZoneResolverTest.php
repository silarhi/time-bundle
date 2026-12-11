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

namespace Silarhi\TimeBundle\Tests\PHPUnit;

use DateTimeZone;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\PHPUnit\MockUserTimeZoneResolver;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;

final class MockUserTimeZoneResolverTest extends TestCase
{
    public function testItAsksTheResolverOfTheAppUntilMocked(): void
    {
        $resolver = new MockUserTimeZoneResolver(new UserTimeZoneResolver(null));
        self::assertNull($resolver->resolve());
        self::assertSame('Europe/Berlin', $resolver->resolveForUser(new User('Europe/Berlin'))?->getName());

        $resolver->mock(new DateTimeZone('Asia/Tokyo'));
        self::assertSame('Asia/Tokyo', $resolver->resolve()?->getName());
        self::assertSame('Asia/Tokyo', $resolver->resolveForUser(new User('Europe/Berlin'))?->getName());

        $resolver->mock(null);
        self::assertNull($resolver->resolve());
        self::assertNull($resolver->resolveForUser(new User('Europe/Berlin')));
    }
}
