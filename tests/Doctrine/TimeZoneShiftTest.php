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

namespace Silarhi\TimeBundle\Tests\Doctrine;

use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Platforms\SQLitePlatform;
use Exception;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Doctrine\Migration\TimeZoneShift;
use Silarhi\TimeBundle\Exception\TimeZoneShiftException;

final class TimeZoneShiftTest extends TestCase
{
    public function testPostgreSql(): void
    {
        self::assertSame(
            'UPDATE "user" SET "created_at" = ("created_at" AT TIME ZONE \'Europe/Paris\') AT TIME ZONE \'UTC\', "updated_at" = ("updated_at" AT TIME ZONE \'Europe/Paris\') AT TIME ZONE \'UTC\'',
            TimeZoneShift::sql(new PostgreSQLPlatform(), 'user', ['created_at', 'updated_at'], 'Europe/Paris', 'UTC'),
        );
    }

    public function testMySqlAndMariaDb(): void
    {
        $sql = 'UPDATE `event` SET `created_at` = CONVERT_TZ(`created_at`, \'Europe/Paris\', \'UTC\')';

        self::assertSame($sql, TimeZoneShift::sql(new MySQL80Platform(), 'event', ['created_at'], 'Europe/Paris', 'UTC'));
        self::assertSame($sql, TimeZoneShift::sql(new MariaDBPlatform(), 'event', ['created_at'], 'Europe/Paris', 'UTC'));
    }

    public function testAnotherPlatformIsRefused(): void
    {
        $this->expectException(TimeZoneShiftException::class);

        TimeZoneShift::sql(new SQLitePlatform(), 'event', ['created_at'], 'Europe/Paris', 'UTC');
    }

    public function testAZoneMustExist(): void
    {
        $this->expectException(Exception::class);

        TimeZoneShift::sql(new PostgreSQLPlatform(), 'event', ['created_at'], 'Europe/Pariss', 'UTC');
    }
}
