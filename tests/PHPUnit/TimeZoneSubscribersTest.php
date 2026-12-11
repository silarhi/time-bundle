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

use Override;
use PHPUnit\Event\Code\Phpt;
use PHPUnit\Event\Code\Test;
use PHPUnit\Event\Code\TestMethod;
use PHPUnit\Event\Test\Finished;
use PHPUnit\Event\Test\PreparationStarted;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use ReflectionProperty;
use Silarhi\TimeBundle\PHPUnit\ApplyTimeZoneSubscriber;
use Silarhi\TimeBundle\PHPUnit\RestoreTimeZoneSubscriber;
use Silarhi\TimeBundle\PHPUnit\TimeZoneSwitcher;
use Silarhi\TimeBundle\Tests\Fixtures\PHPUnit\InTokyo;

/** The events of PHPUnit are built by hand: they have no public constructor that holds across its majors */
final class TimeZoneSubscribersTest extends TestCase
{
    #[Override]
    protected function tearDown(): void
    {
        date_default_timezone_set('UTC');
    }

    public function testATestMethodGetsItsZoneUntilItFinishes(): void
    {
        $switcher = new TimeZoneSwitcher();

        (new ApplyTimeZoneSubscriber($switcher))->notify($this->preparationStarted($this->testMethod(InTokyo::class, 'inNewYork')));
        self::assertSame('America/New_York', date_default_timezone_get());

        (new RestoreTimeZoneSubscriber($switcher))->notify((new ReflectionClass(Finished::class))->newInstanceWithoutConstructor());
        self::assertSame('UTC', date_default_timezone_get());
    }

    public function testAPhptKeepsTheZone(): void
    {
        (new ApplyTimeZoneSubscriber(new TimeZoneSwitcher()))->notify($this->preparationStarted((new ReflectionClass(Phpt::class))->newInstanceWithoutConstructor()));

        self::assertSame('UTC', date_default_timezone_get());
    }

    /**
     * @param class-string $class
     */
    private function testMethod(string $class, string $method): TestMethod
    {
        $test = (new ReflectionClass(TestMethod::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(TestMethod::class, 'className'))->setValue($test, $class);
        (new ReflectionProperty(TestMethod::class, 'methodName'))->setValue($test, $method);

        return $test;
    }

    private function preparationStarted(Test $test): PreparationStarted
    {
        $event = (new ReflectionClass(PreparationStarted::class))->newInstanceWithoutConstructor();
        (new ReflectionProperty(PreparationStarted::class, 'test'))->setValue($event, $test);

        return $event;
    }
}
