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

namespace Silarhi\TimeBundle\Tests\Functional;

use function is_array;

use LogicException;
use Override;
use PHPUnit\Framework\Attributes\Group;

use function restore_exception_handler;
use function set_exception_handler;

use Silarhi\TimeBundle\PHPUnit\UserTimeZoneSensitiveTrait;
use Silarhi\TimeBundle\Tests\Fixtures\TestKernel;
use Silarhi\TimeBundle\Tests\Fixtures\User;
use Silarhi\TimeBundle\Zone\TimeZones;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\ErrorHandler\ErrorHandler;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

use function sys_get_temp_dir;

#[Group('bundle')]
final class UserTimeZoneSensitiveTraitTest extends KernelTestCase
{
    use UserTimeZoneSensitiveTrait;

    private static bool $withTheBundle = true;

    #[Override]
    protected function setUp(): void
    {
        (new Filesystem())->remove(sys_get_temp_dir() . '/silarhi-time-bundle');
        self::$withTheBundle = true;
    }

    #[Override]
    protected function tearDown(): void
    {
        parent::tearDown();

        // FrameworkBundle 6.4 registers its error handler when the kernel boots, 7.x no longer does
        $handler = set_exception_handler(null);
        restore_exception_handler();
        if (is_array($handler) && $handler[0] instanceof ErrorHandler) {
            restore_exception_handler();
        }
    }

    public function testEveryUserReadsInTheZoneMocked(): void
    {
        self::mockUserTimeZone('Asia/Tokyo');

        self::assertSame('Asia/Tokyo', $this->timeZones()->user()->getName());
        self::assertSame('Asia/Tokyo', $this->timeZones()->forUser(new User('Europe/Berlin'))->getName());
    }

    public function testNoZoneIsTheAppZone(): void
    {
        self::mockUserTimeZone(null);

        self::assertSame('Europe/Paris', $this->timeZones()->forUser(new User('Europe/Berlin'))->getName());
    }

    public function testANewKernelStartsWithoutTheMock(): void
    {
        self::assertSame('Europe/Berlin', $this->timeZones()->forUser(new User('Europe/Berlin'))->getName());
    }

    public function testItNeedsTheBundle(): void
    {
        self::$withTheBundle = false;
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('mockUserTimeZone() needs the Time Bundle');

        self::mockUserTimeZone('Asia/Tokyo');
    }

    /**
     * @param array<mixed> $options
     */
    #[Override]
    protected static function createKernel(array $options = []): KernelInterface
    {
        return new TestKernel(self::$withTheBundle ? ['app_timezone' => 'Europe/Paris'] : null);
    }

    private function timeZones(): TimeZones
    {
        $timeZones = self::getContainer()->get('test.time_zones');
        self::assertInstanceOf(TimeZones::class, $timeZones);

        return $timeZones;
    }
}
