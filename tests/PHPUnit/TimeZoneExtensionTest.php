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

use Override;

use const PHP_BINARY;

use PHPUnit\Framework\TestCase;
use PHPUnit\Runner\Extension\ParameterCollection;
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;
use Silarhi\TimeBundle\PHPUnit\TimeZoneExtension;

final class TimeZoneExtensionTest extends TestCase
{
    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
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
}
