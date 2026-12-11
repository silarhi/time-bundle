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

use function is_a;
use function is_string;

use Override;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;

use function sprintf;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;

/**
 * Refuses, when the container builds, a user_timezone_resolver service that is not a UserTimeZoneResolverInterface:
 * the first page would fail otherwise, and a service that does not exist.
 */
final class CheckUserTimeZoneResolverPass implements CompilerPassInterface
{
    #[Override]
    public function process(ContainerBuilder $container): void
    {
        // Follows the alias, and throws for a service that does not exist
        $definition = $container->findDefinition(UserTimeZoneResolverInterface::class);
        $class = $container->getParameterBag()->resolveValue($definition->getClass());
        if (!is_string($class) || !is_a($class, UserTimeZoneResolverInterface::class, true)) {
            throw new InvalidArgumentException(sprintf('The service "%s" of silarhi_time.user_timezone_resolver must implement "%s".', $container->getAlias(UserTimeZoneResolverInterface::class), UserTimeZoneResolverInterface::class));
        }
    }
}
