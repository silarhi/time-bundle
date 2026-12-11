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
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\DefaultTimeZoneProvider;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorage;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;
use Symfony\Component\Security\Core\User\InMemoryUser;

final class DefaultTimeZoneProviderTest extends TestCase
{
    public function testTheLoggedInUserGivesTheZone(): void
    {
        self::assertSame('Europe/Berlin', $this->provider(new User('Europe/Berlin'))->getTimeZone()?->getName());
    }

    public function testNoZoneWithoutAUserWhoHasOne(): void
    {
        self::assertNull($this->provider(new User(null))->getTimeZone());
        self::assertNull($this->provider(new User('Europe/Pariss'))->getTimeZone());
        self::assertNull($this->provider(new InMemoryUser('visitor', null))->getTimeZone());
        self::assertNull((new DefaultTimeZoneProvider(new TokenStorage()))->getTimeZone());
        self::assertNull((new DefaultTimeZoneProvider())->getTimeZone());
    }

    public function testAGivenUser(): void
    {
        self::assertSame('Asia/Singapore', (new DefaultTimeZoneProvider())->getTimeZoneForUser(new User('Asia/Singapore'))?->getName());
    }

    private function provider(User|InMemoryUser $user): DefaultTimeZoneProvider
    {
        $tokenStorage = new TokenStorage();
        $tokenStorage->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));

        return new DefaultTimeZoneProvider($tokenStorage);
    }
}
