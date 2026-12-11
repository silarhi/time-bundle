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

namespace Silarhi\TimeBundle\DependencyInjection;

use Override;
use Silarhi\TimeBundle\PHPUnit\MockUserTimeZoneResolver;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Reference;

/**
 * In the test environment (framework.test), wraps the resolver of the app in MockUserTimeZoneResolver, which
 * UserTimeZoneSensitiveTrait::mockUserTimeZone() drives.
 */
final class MockUserTimeZoneResolverPass implements CompilerPassInterface
{
    #[Override]
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('test.service_container')) {
            return;
        }

        $container->register(MockUserTimeZoneResolver::class, MockUserTimeZoneResolver::class)
            ->setArguments([new Reference((string) $container->getAlias(UserTimeZoneResolverInterface::class))]);
        $container->setAlias(UserTimeZoneResolverInterface::class, MockUserTimeZoneResolver::class);
    }
}
