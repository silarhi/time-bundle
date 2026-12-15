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

namespace Silarhi\TimeBundle\Tests\Fixtures;

use Override;
use Silarhi\TimeBundle\TimeBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

use function sys_get_temp_dir;

/**
 * The kernel of an app, as KernelTestCase builds it from KERNEL_CLASS: read by TimeZoneExtension. Its environment
 * "without_bundle" does not register the Time Bundle.
 */
final class AppKernel extends Kernel
{
    use MicroKernelTrait;

    #[Override]
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        if ('without_bundle' !== $this->getEnvironment()) {
            yield new TimeBundle();
        }
    }

    #[Override]
    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/silarhi-time-bundle/app-kernel/' . $this->getEnvironment() . '/cache';
    }

    #[Override]
    public function getLogDir(): string
    {
        return sys_get_temp_dir() . '/silarhi-time-bundle/logs';
    }

    #[Override]
    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', ['test' => true, 'secret' => 'test', 'http_method_override' => false, 'default_locale' => 'fr']);
            if ('without_bundle' === $this->getEnvironment()) {
                return;
            }

            $container->loadFromExtension('silarhi_time', [
                'app_timezone' => 'America/New_York',
                'system_timezone' => 'Asia/Tokyo',
                'set_php_timezone' => true,
                'formats' => ['filename' => 'y-MM-dd_HHmmss', 'receipt' => ['fr' => "dd/MM/y 'à' HH:mm", 'skeleton' => 'ddMMyHHmm']],
            ]);
        });
    }
}
