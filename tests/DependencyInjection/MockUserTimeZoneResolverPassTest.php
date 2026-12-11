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

namespace Silarhi\TimeBundle\Tests\DependencyInjection;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\DependencyInjection\MockUserTimeZoneResolverPass;
use Silarhi\TimeBundle\PHPUnit\MockUserTimeZoneResolver;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

#[Group('bundle')]
final class MockUserTimeZoneResolverPassTest extends TestCase
{
    public function testTheTestEnvironmentWrapsTheResolver(): void
    {
        $container = $this->container();
        $container->register('test.service_container');

        (new MockUserTimeZoneResolverPass())->process($container);

        self::assertSame(MockUserTimeZoneResolver::class, (string) $container->getAlias(UserTimeZoneResolverInterface::class));
        self::assertEquals(new Reference(UserTimeZoneResolver::class), $container->getDefinition(MockUserTimeZoneResolver::class)->getArgument(0));
    }

    public function testOtherEnvironmentsKeepIt(): void
    {
        $container = $this->container();

        (new MockUserTimeZoneResolverPass())->process($container);

        self::assertSame(UserTimeZoneResolver::class, (string) $container->getAlias(UserTimeZoneResolverInterface::class));
        self::assertFalse($container->hasDefinition(MockUserTimeZoneResolver::class));
    }

    private function container(): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->register(UserTimeZoneResolver::class);
        $container->setAlias(UserTimeZoneResolverInterface::class, UserTimeZoneResolver::class);

        return $container;
    }
}
