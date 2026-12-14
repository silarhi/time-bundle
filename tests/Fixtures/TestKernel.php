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

use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;

use function md5;

use Override;
use Psr\Clock\ClockInterface as PsrClockInterface;

use function serialize;

use Silarhi\TimeBundle\EasyAdmin\TimeZoneFieldConfigurator;
use Silarhi\TimeBundle\TimeBundle;
use Silarhi\TimeBundle\Zone\TimeZones;
use stdClass;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Clock\ClockInterface;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

use function sys_get_temp_dir;

final class TestKernel extends Kernel
{
    use MicroKernelTrait;

    /**
     * @param array<string, mixed>|null $timeConfig null: without the Time Bundle
     * @param bool                      $withClock  false: without the clock service, as without symfony/clock
     */
    public function __construct(
        private readonly ?array $timeConfig = ['app_timezone' => 'Europe/Paris'],
        private readonly bool $withClock = true,
    ) {
        parent::__construct('test', false);
    }

    #[Override]
    protected function build(ContainerBuilder $container): void
    {
        if ($this->withClock) {
            return;
        }

        // What Symfony does without symfony/clock, before the passes of the bundles
        $container->addCompilerPass(new class implements CompilerPassInterface {
            #[Override]
            public function process(ContainerBuilder $container): void
            {
                $container->removeDefinition('clock');
                $container->removeAlias(ClockInterface::class);
                $container->removeAlias(PsrClockInterface::class);
            }
        }, PassConfig::TYPE_BEFORE_OPTIMIZATION, 100);
    }

    #[Override]
    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new DoctrineBundle();
        if (null !== $this->timeConfig) {
            yield new TimeBundle();
        }
    }

    #[Override]
    public function getCacheDir(): string
    {
        return sys_get_temp_dir() . '/silarhi-time-bundle/' . md5(serialize([$this->timeConfig, $this->withClock])) . '/cache';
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
            $container->loadFromExtension('framework', [
                'test' => true,
                'secret' => 'test',
                'http_method_override' => false,
                'form' => ['enabled' => true, 'csrf_protection' => false],
                'csrf_protection' => false,
                'serializer' => ['enabled' => true],
                'default_locale' => 'fr',
            ]);
            $container->loadFromExtension('twig', ['strict_variables' => true]);
            $container->loadFromExtension('doctrine', ['dbal' => ['url' => 'sqlite:///:memory:']]);
            // read by TimeBundleTest, unused otherwise: the compiler would remove them
            $container->setAlias('test.form_factory', 'form.factory')->setPublic(true);
            $container->setAlias('test.serializer', 'serializer')->setPublic(true);
            if (null === $this->timeConfig) {
                return;
            }

            $container->loadFromExtension('silarhi_time', $this->timeConfig);
            $container->register(NewYorkTimeZoneResolver::class);
            $container->register('not_a_resolver', stdClass::class);
            $container->setAlias('test.time_zones', TimeZones::class)->setPublic(true);
            $container->setAlias('test.time_zone_field_configurator', TimeZoneFieldConfigurator::class)->setPublic(true);
        });
    }
}
