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

namespace Silarhi\TimeBundle;

use function class_exists;
use function date_default_timezone_set;

use Doctrine\DBAL\Types\DateTimeUtcImmutableType;
use Doctrine\DBAL\Types\DateTimeUtcType;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;

use function in_array;
use function interface_exists;
use function is_array;
use function is_bool;
use function is_string;

use LogicException;
use Override;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\DependencyInjection\CheckUserTimeZoneResolverPass;
use Silarhi\TimeBundle\DependencyInjection\MockUserTimeZoneResolverPass;
use Silarhi\TimeBundle\DependencyInjection\SystemClockPass;
use Silarhi\TimeBundle\EasyAdmin\TimeZoneFieldConfigurator;
use Silarhi\TimeBundle\Form\Extension\DateTimeTypeExtension;
use Silarhi\TimeBundle\Form\Type\AppDayType;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Twig\TimeExtension;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

use function Symfony\Component\DependencyInjection\Loader\Configurator\param;
use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function timezone_identifiers_list;

use Twig\Extension\AbstractExtension;

final class TimeBundle extends AbstractBundle
{
    private const APP_CALENDAR = '.silarhi_time.app_calendar';

    /** The calendar AppCalendar::get() gave before the kernel booted: a test's, given back at shutdown */
    private ?AppCalendar $previousCalendar = null;

    protected string $extensionAlias = 'silarhi_time';

    #[Override]
    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new CheckUserTimeZoneResolverPass());
        // After the check, which reads the resolver of the app
        $container->addCompilerPass(new MockUserTimeZoneResolverPass());
        $container->addCompilerPass(new SystemClockPass());
    }

    #[Override]
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('app_timezone')
                    ->info('The zone of the rules of the app: its days, periods, deadlines and crons')
                    ->isRequired()
                    ->cannotBeEmpty()
                    ->validate()
                        ->ifTrue(static fn (mixed $zone): bool => !in_array($zone, timezone_identifiers_list(), true))
                        ->thenInvalid('%s is not a time zone identifier')
                    ->end()
                ->end()
                ->scalarNode('locale')
                    ->info('The locale the dates are written in')
                    ->defaultValue('%kernel.default_locale%')
                ->end()
                ->arrayNode('formats')
                    ->info('ICU patterns by name, added to or replacing date, date_time, time and long (DateFormatter::DEFAULT_PATTERNS)')
                    ->useAttributeAsKey('name')
                    ->scalarPrototype()->end()
                ->end()
                ->scalarNode('user_timezone_resolver')
                    ->info('The id of a UserTimeZoneResolverInterface service; by default, UserTimeZoneResolver: the zone of the user entity (UserTimeZoneAwareInterface)')
                    ->defaultNull()
                ->end()
                ->booleanNode('system_timezone')
                    ->info('Sets PHP\'s zone to UTC when the kernel boots, whatever the php.ini: turn it on with doctrine_utc_types and the migration of the stored dates')
                    ->defaultFalse()
                ->end()
                ->booleanNode('doctrine_utc_types')
                    ->info('Stores datetime and datetime_immutable in UTC (DBAL\'s UTC types), whatever the zone of the object')
                    ->defaultFalse()
                ->end()
                ->booleanNode('serializer_utc')
                    ->info('The serializer writes the dates in RFC 3339, in UTC ("2026-12-11T09:30:00Z")')
                    ->defaultFalse()
                ->end()
            ->end();
    }

    #[Override]
    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $enabled = $this->readSwitches($builder);

        if ($enabled['doctrine_utc_types'] && !class_exists(DateTimeUtcImmutableType::class)) {
            // Run by the lowest dependencies only, which upload no coverage
            throw new LogicException('silarhi_time.doctrine_utc_types needs the UTC types of doctrine/dbal 4.5 or later'); // @codeCoverageIgnore
        }
        if ($enabled['doctrine_utc_types'] && $builder->hasExtension('doctrine')) {
            $builder->prependExtensionConfig('doctrine', ['dbal' => ['types' => [
                'datetime_immutable' => DateTimeUtcImmutableType::class,
                'datetime' => DateTimeUtcType::class,
            ]]]);
        }

        // Symfony 8.2 configures the serializer in its own bundle, 7.4 under framework
        $serializer = ['default_context' => [
            'datetime_format' => 'Y-m-d\TH:i:sp',
            'datetime_timezone' => TimeZones::SYSTEM,
        ]];
        if ($enabled['serializer_utc'] && $builder->hasExtension('serializer')) {
            $builder->prependExtensionConfig('serializer', $serializer);
        } elseif ($enabled['serializer_utc'] && $builder->hasExtension('framework')) {
            // Symfony < 8.2: run by the lowest dependencies only, which upload no coverage
            $builder->prependExtensionConfig('framework', ['serializer' => $serializer]); // @codeCoverageIgnore
        }
    }

    /**
     * @param array<mixed> $config
     */
    #[Override]
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        ['app_timezone' => $appTimeZone, 'locale' => $locale, 'formats' => $formats, 'user_timezone_resolver' => $userTimeZoneResolver, 'system_timezone' => $systemTimeZone] = $config;
        if (!is_string($appTimeZone) || !is_string($locale) || !is_array($formats) || null !== $userTimeZoneResolver && !is_string($userTimeZoneResolver) || !is_bool($systemTimeZone)) {
            // The configuration tree types them
            throw new LogicException('This code should not be reached!'); // @codeCoverageIgnore
        }

        $container->parameters()
            ->set('silarhi_time.app_timezone', $appTimeZone)
            ->set('silarhi_time.system_timezone', $systemTimeZone);

        $services = $container->services();
        $services->set(UserTimeZoneResolver::class)
            ->args([service('security.token_storage')->nullOnInvalid()]);
        $services->alias(UserTimeZoneResolverInterface::class, $userTimeZoneResolver ?? UserTimeZoneResolver::class);
        $services->set(TimeZones::class)
            ->args([param('silarhi_time.app_timezone'), service(UserTimeZoneResolverInterface::class)]);
        // The clock service of the app, replaced by the system clock without one (SystemClockPass)
        $services->alias(SystemClockPass::CLOCK, 'clock');
        $services->set(AppCalendar::class)
            ->args([service(TimeZones::class), service(SystemClockPass::CLOCK)]);
        // For AppCalendar::get(), set when the kernel boots
        $services->alias(self::APP_CALENDAR, AppCalendar::class)
            ->public();
        $services->set(DateFormatter::class)
            ->args([service(TimeZones::class), $locale, $formats]);

        if (class_exists(AbstractExtension::class)) {
            $services->set(TimeExtension::class)
                ->args([service(DateFormatter::class), service(AppCalendar::class)])
                ->tag('twig.extension');
        }

        if (interface_exists(FieldConfiguratorInterface::class)) {
            $services->set(TimeZoneFieldConfigurator::class)
                ->args([service(TimeZones::class)])
                ->tag('ea.field_configurator', ['priority' => TimeZoneFieldConfigurator::PRIORITY]);
        }

        if (class_exists(AbstractType::class)) {
            $services->set(DateTimeTypeExtension::class)
                ->args([service(TimeZones::class)])
                ->tag('form.type_extension');
            $services->set(AppDayType::class)
                ->args([service(TimeZones::class)])
                ->tag('form.type');
        }
    }

    #[Override]
    public function boot(): void
    {
        if (true === $this->container?->getParameter('silarhi_time.system_timezone')) {
            date_default_timezone_set(TimeZones::SYSTEM);
        }

        $calendar = true === $this->container?->has(self::APP_CALENDAR) ? $this->container->get(self::APP_CALENDAR) : null;
        if ($calendar instanceof AppCalendar) {
            $this->previousCalendar = AppCalendar::set($calendar);
        }
    }

    #[Override]
    public function shutdown(): void
    {
        AppCalendar::set($this->previousCalendar);
        $this->previousCalendar = null;
    }

    /**
     * The switches that prepend the config of other bundles, read before the configuration is processed: the last
     * value written wins, as it will once processed.
     *
     * @return array{doctrine_utc_types: bool, serializer_utc: bool}
     */
    private function readSwitches(ContainerBuilder $builder): array
    {
        $enabled = ['doctrine_utc_types' => false, 'serializer_utc' => false];
        foreach ($builder->getExtensionConfig($this->extensionAlias) as $config) {
            foreach ($enabled as $name => $value) {
                $switch = is_array($config) ? $config[$name] ?? null : null;
                $enabled[$name] = is_bool($switch) ? $switch : $value;
            }
        }

        return $enabled;
    }
}
