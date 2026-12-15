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

namespace Silarhi\TimeBundle\PHPUnit;

use function class_exists;
use function date_default_timezone_set;
use function get_debug_type;
use function interface_exists;
use function is_a;
use function is_string;

use LogicException;
use Override;
use PHPUnit\Runner\Extension\Extension;
use PHPUnit\Runner\Extension\Facade;
use PHPUnit\Runner\Extension\ParameterCollection;
use PHPUnit\TextUI\Configuration\Configuration;
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Clock\NativeClock;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\Clock;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * The zones of a run, read from the silarhi_time configuration of the app: its kernel (KERNEL_CLASS, as KernelTestCase
 * finds it) boots once when the run starts. Each test then has AppCalendar::get() in the app zone, PHP runs in the
 * system zone with set_php_timezone, and TimeServicesTrait builds the services of that configuration.
 *
 *     <extensions>
 *         <bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension"/>
 *     </extensions>
 *
 * Without Symfony, its parameters "app_timezone" and "system_timezone" (UTC by default) are the configuration; with a
 * kernel, they replace its zones. "timezone": PHP's zone for the run whatever the configuration (a zone far from UTC,
 * where the code that leans on the php.ini fails at once).
 */
final class TimeZoneExtension implements Extension
{
    #[Override]
    public function bootstrap(Configuration $configuration, Facade $facade, ParameterCollection $parameters): void
    {
        // PHPUnit calls it before it collects coverage
        $facade->registerSubscribers(...self::subscribers($parameters)); // @codeCoverageIgnore
    }

    /**
     * Reads the configuration, sets the zone of the run, and gives the subscribers of #[WithTimeZone].
     *
     * @param class-string<KernelInterface>|null $kernelClass by default KERNEL_CLASS
     *
     * @return array{ApplyTimeZoneSubscriber, RestoreTimeZoneSubscriber}
     *
     * @internal
     */
    public static function subscribers(ParameterCollection $parameters, ?string $kernelClass = null): array
    {
        $configuration = self::configuration($parameters, $kernelClass ?? self::kernelClass());
        TimeConfiguration::set($configuration);

        $timeZone = $parameters->has('timezone') ? $parameters->get('timezone') : null;
        if (null === $timeZone && true === $configuration?->setPhpTimeZone) {
            // As the kernel sets it when it boots: the tests without a kernel run in the zone of the app's code
            $timeZone = $configuration->systemTimeZone;
        }
        if (null !== $timeZone) {
            date_default_timezone_set(TimeZones::create($timeZone)->getName());
        }

        $switcher = new TimeZoneSwitcher($configuration instanceof TimeConfiguration ? self::calendar($configuration) : null);

        return [new ApplyTimeZoneSubscriber($switcher), new RestoreTimeZoneSubscriber($switcher)];
    }

    /**
     * The configuration of the kernel of the app, its zones replaced by the app_timezone and system_timezone
     * parameters when given; without a kernel, those of the parameters; null without either.
     *
     * @param class-string<KernelInterface>|null $kernelClass
     *
     * @throws LogicException when system_timezone is given without a kernel nor app_timezone
     */
    private static function configuration(ParameterCollection $parameters, ?string $kernelClass): ?TimeConfiguration
    {
        $configuration = null !== $kernelClass ? self::read($kernelClass) : null;
        $appTimeZone = $parameters->has('app_timezone') ? $parameters->get('app_timezone') : $configuration?->appTimeZone;
        $systemTimeZone = $parameters->has('system_timezone') ? $parameters->get('system_timezone') : $configuration?->systemTimeZone;
        if (null === $appTimeZone) {
            return null !== $systemTimeZone ? throw new LogicException('The system_timezone parameter of TimeZoneExtension needs the app_timezone parameter, or the kernel of the app.') : null;
        }

        return new TimeConfiguration($appTimeZone, $systemTimeZone ?? 'UTC', $configuration->setPhpTimeZone ?? false, $configuration?->locale, $configuration->formats ?? []);
    }

    /**
     * Boots the kernel of the app as KernelTestCase does (APP_ENV, else "test"; APP_DEBUG, else on), and shuts it down;
     * null when the app does not register the bundle.
     *
     * @param class-string<KernelInterface> $kernelClass
     */
    private static function read(string $kernelClass): ?TimeConfiguration
    {
        $environment = $_ENV['APP_ENV'] ?? $_SERVER['APP_ENV'] ?? 'test';
        $debug = $_ENV['APP_DEBUG'] ?? $_SERVER['APP_DEBUG'] ?? true;

        $kernel = new $kernelClass(is_string($environment) ? $environment : 'test', (bool) $debug);
        // FrameworkBundle 6.4 registers its exception handler when the kernel boots: the run keeps its own
        $exceptionHandler = self::getExceptionHandler();
        $kernel->boot();
        try {
            $container = $kernel->getContainer();

            // An app that runs the extension without the bundle: #[WithTimeZone] and the zone of the run only
            return $container->hasParameter('silarhi_time.app_timezone') ? TimeConfiguration::fromContainer($container) : null;
        } finally {
            $kernel->shutdown();
            self::restoreExceptionHandler($exceptionHandler);
        }
    }

    private static function getExceptionHandler(): ?callable
    {
        $handler = set_exception_handler(null);
        restore_exception_handler();

        return $handler;
    }

    /** Removes the exception handlers set since $handler was the current one */
    private static function restoreExceptionHandler(?callable $handler): void
    {
        while (null !== ($current = self::getExceptionHandler()) && $current !== $handler) {
            restore_exception_handler();
        }
    }

    /**
     * @return class-string<KernelInterface>|null
     *
     * @throws LogicException when KERNEL_CLASS names no kernel
     */
    private static function kernelClass(): ?string
    {
        $class = $_ENV['KERNEL_CLASS'] ?? $_SERVER['KERNEL_CLASS'] ?? null;
        if (null === $class || !interface_exists(KernelInterface::class)) {
            return null;
        }
        if (!is_string($class) || !is_a($class, KernelInterface::class, true)) {
            throw new LogicException('KERNEL_CLASS names no kernel: ' . (is_string($class) ? $class : get_debug_type($class)));
        }

        return $class;
    }

    /** On Symfony's global clock, so that ClockSensitiveTrait::mockTime() moves its days too; without symfony/clock, the system clock */
    private static function calendar(TimeConfiguration $configuration): AppCalendar
    {
        return new AppCalendar(new TimeZones($configuration->appTimeZone, new UserTimeZoneResolver(null), $configuration->systemTimeZone), class_exists(Clock::class) ? new Clock() : new NativeClock());
    }
}
