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

use function date_default_timezone_get;
use function date_default_timezone_set;
use function dirname;
use function escapeshellarg;
use function exec;
use function implode;

use LogicException;
use Override;

use const PHP_BINARY;

use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use PHPUnit\Runner\Extension\ParameterCollection;
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;
use Silarhi\TimeBundle\PHPUnit\TimeConfiguration;
use Silarhi\TimeBundle\PHPUnit\TimeZoneExtension;
use Silarhi\TimeBundle\Tests\Fixtures\AppKernel;
use stdClass;
use Throwable;

final class TimeZoneExtensionTest extends TestCase
{
    /** @var array<mixed> */
    private array $server = [];

    #[Override]
    protected function setUp(): void
    {
        // The KERNEL_CLASS of this suite is no app: a test gives the kernel it reads
        $this->server = $_SERVER;
        unset($_SERVER['KERNEL_CLASS']);
    }

    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
        TimeConfiguration::set(null);
        $_SERVER = $this->server;
    }

    public function testTheZoneOfTheRun(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['timezone' => 'Pacific/Kiritimati']));

        self::assertSame('Pacific/Kiritimati', date_default_timezone_get());
    }

    public function testNoZoneKeepsThePhpIni(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray([]));

        self::assertSame('UTC', date_default_timezone_get());
    }

    public function testAnUnknownZoneFailsLoudly(): void
    {
        $this->expectException(InvalidTimeZoneException::class);

        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['timezone' => 'Europe/Pariss']));
    }

    #[Group('bundle')]
    public function testTheConfigurationOfTheApp(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray([]), AppKernel::class);

        $configuration = TimeConfiguration::get();
        self::assertSame('America/New_York', $configuration->appTimeZone);
        self::assertSame('Asia/Tokyo', $configuration->systemTimeZone);
        self::assertTrue($configuration->setPhpTimeZone);
        self::assertSame('fr', $configuration->getLocale());
        self::assertSame(['filename' => 'y-MM-dd_HHmmss', 'receipt' => ['fr' => "dd/MM/y 'à' HH:mm", 'skeleton' => 'ddMMyHHmm']], $configuration->formats);
        // set_php_timezone: the run in the system zone, as the kernel sets it when it boots
        self::assertSame('Asia/Tokyo', date_default_timezone_get());
    }

    #[Group('bundle')]
    public function testTheKernelOfTheAppLeavesTheExceptionHandlerOfTheRun(): void
    {
        $handler = static function (Throwable $exception): void {
        };
        set_exception_handler($handler);
        try {
            TimeZoneExtension::subscribers(ParameterCollection::fromArray([]), AppKernel::class);

            $current = set_exception_handler(null);
            restore_exception_handler();
            self::assertSame($handler, $current);
        } finally {
            restore_exception_handler();
        }
    }

    #[Group('bundle')]
    public function testTheZoneOfTheRunWinsOverTheSystemZone(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['timezone' => 'Pacific/Kiritimati']), AppKernel::class);

        self::assertSame('Pacific/Kiritimati', date_default_timezone_get());
    }

    #[Group('bundle')]
    public function testTheAppZoneOfTheParameterWinsOverTheConfiguration(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['app_timezone' => 'Europe/Paris']), AppKernel::class);

        self::assertSame('Europe/Paris', TimeConfiguration::get()->appTimeZone);
        self::assertSame('Asia/Tokyo', TimeConfiguration::get()->systemTimeZone);
    }

    #[Group('bundle')]
    public function testAnAppWithoutTheBundleHasNoConfiguration(): void
    {
        $_SERVER['APP_ENV'] = 'without_bundle';
        TimeZoneExtension::subscribers(ParameterCollection::fromArray([]), AppKernel::class);

        self::assertNull(TimeConfiguration::current());
        self::assertSame('UTC', date_default_timezone_get());
    }

    public function testWithoutAKernelTheAppZoneOfTheParameter(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['app_timezone' => 'Europe/Paris']));

        self::assertSame('Europe/Paris', TimeConfiguration::get()->appTimeZone);
        self::assertSame('UTC', TimeConfiguration::get()->systemTimeZone);
    }

    public function testWithoutAKernelTheZonesOfTheParameters(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['app_timezone' => 'Europe/Paris', 'system_timezone' => 'Europe/London']));

        self::assertSame('Europe/Paris', TimeConfiguration::get()->appTimeZone);
        self::assertSame('Europe/London', TimeConfiguration::get()->systemTimeZone);
        // The parameters set no zone for the run: "timezone" does
        self::assertSame('UTC', date_default_timezone_get());
    }

    #[Group('bundle')]
    public function testTheSystemZoneOfTheParameterWinsOverTheConfiguration(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['system_timezone' => 'Europe/London']), AppKernel::class);

        self::assertSame('America/New_York', TimeConfiguration::get()->appTimeZone);
        self::assertSame('Europe/London', TimeConfiguration::get()->systemTimeZone);
        // set_php_timezone of the configuration, on the system zone of the parameter
        self::assertSame('Europe/London', date_default_timezone_get());
    }

    public function testWithoutAKernelTheSystemZoneNeedsTheAppZone(): void
    {
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('The system_timezone parameter of TimeZoneExtension needs the app_timezone parameter, or the kernel of the app.');

        TimeZoneExtension::subscribers(ParameterCollection::fromArray(['system_timezone' => 'Europe/London']));
    }

    public function testWithoutAKernelNorTheParameterNoConfiguration(): void
    {
        TimeZoneExtension::subscribers(ParameterCollection::fromArray([]));

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('No silarhi_time configuration');

        TimeConfiguration::get();
    }

    #[Group('bundle')]
    public function testTheKernelOfKernelClass(): void
    {
        $_SERVER['KERNEL_CLASS'] = AppKernel::class;
        TimeZoneExtension::subscribers(ParameterCollection::fromArray([]));

        self::assertSame('America/New_York', TimeConfiguration::get()->appTimeZone);
    }

    #[Group('bundle')]
    public function testAKernelClassThatNamesNoKernelFailsLoudly(): void
    {
        $_SERVER['KERNEL_CLASS'] = stdClass::class;

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('KERNEL_CLASS names no kernel: stdClass');

        TimeZoneExtension::subscribers(ParameterCollection::fromArray([]));
    }

    /** PHPUnit runs the extension: the zone of the run, then the #[WithTimeZone] of each test, restored after it */
    public function testAPhpUnitRun(): void
    {
        $root = dirname(__DIR__, 2);
        exec(implode(' ', [
            escapeshellarg(PHP_BINARY),
            escapeshellarg($root . '/vendor/bin/phpunit'),
            '--configuration', escapeshellarg($root . '/tests/Fixtures/PHPUnit/phpunit.xml'),
            '--no-coverage', '--no-progress', '2>&1',
        ]), $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
    }

    /** PHPUnit runs the extension in an app: it reads the configuration from the kernel of KERNEL_CLASS */
    #[Group('bundle')]
    public function testAPhpUnitRunInAnApp(): void
    {
        $root = dirname(__DIR__, 2);
        exec(implode(' ', [
            escapeshellarg(PHP_BINARY),
            escapeshellarg($root . '/vendor/bin/phpunit'),
            '--configuration', escapeshellarg($root . '/tests/Fixtures/PHPUnit/Kernel/phpunit.xml'),
            '--no-coverage', '--no-progress', '2>&1',
        ]), $output, $exitCode);

        self::assertSame(0, $exitCode, implode("\n", $output));
    }
}
