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
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class UserTimeZoneResolverTest extends TestCase
{
    public function testTheLoggedInUserGivesTheZone(): void
    {
        self::assertSame('Europe/Berlin', $this->resolver(new User('Europe/Berlin'))->resolve()?->getName());
    }

    public function testNoZoneWithoutAUserWhoHasOne(): void
    {
        self::assertNull($this->resolver(new User(null))->resolve());
        self::assertNull($this->resolver(new InMemoryUser('visitor', null))->resolve());
        self::assertNull((new UserTimeZoneResolver(new TokenStorage()))->resolve());
        self::assertNull((new UserTimeZoneResolver(null))->resolve());
    }

    public function testAnUnknownZoneFailsLoudly(): void
    {
        $this->expectException(InvalidTimeZoneException::class);
        $this->expectExceptionMessage('Unable to read the time zone "Europe/Pariss" of the Silarhi\\TimeBundle\\Tests\\Fixtures\\User user');

        $this->resolver(new User('Europe/Pariss'))->resolve();
    }

    public function testAGivenUser(): void
    {
        self::assertSame('Asia/Singapore', (new UserTimeZoneResolver(null))->resolveForUser(new User('Asia/Singapore'))?->getName());
    }

    private function resolver(User|InMemoryUser $user): UserTimeZoneResolver
    {
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));

        return new UserTimeZoneResolver($tokenStorage);
    }
}
