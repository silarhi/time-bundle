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

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\MariaDBPlatform;
use Doctrine\DBAL\Platforms\MySQL80Platform;
use Doctrine\DBAL\Platforms\OraclePlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Doctrine\Migration\TimeZoneShift;
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;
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

        TimeZoneShift::sql(new OraclePlatform(), 'event', ['created_at'], 'Europe/Paris', 'UTC');
    }

    public function testAMySqlServerWithoutItsZoneTablesIsRefused(): void
    {
        $this->expectException(TimeZoneShiftException::class);
        $this->expectExceptionMessage('the time zone tables of the server are not loaded');

        TimeZoneShift::assertSupported($this->connection(new MySQL80Platform(), null), 'Europe/Paris');
    }

    public function testAMySqlServerWithItsZoneTablesConverts(): void
    {
        $this->expectNotToPerformAssertions();

        TimeZoneShift::assertSupported($this->connection(new MariaDBPlatform(), '2026-01-01 01:00:00'), 'Europe/Paris');
    }

    public function testPostgreSqlKnowsEveryZone(): void
    {
        $connection = $this->createMock(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn(new PostgreSQLPlatform());
        $connection->expects(self::never())->method('fetchOne');

        TimeZoneShift::assertSupported($connection, 'Europe/Paris');
    }

    public function testAZoneMustExist(): void
    {
        $this->expectException(InvalidTimeZoneException::class);

        TimeZoneShift::sql(new PostgreSQLPlatform(), 'event', ['created_at'], 'Europe/Pariss', 'UTC');
    }

    /** $converted: what CONVERT_TZ gives, NULL without the zone tables */
    private function connection(AbstractPlatform $platform, ?string $converted): Connection
    {
        $connection = self::createStub(Connection::class);
        $connection->method('getDatabasePlatform')->willReturn($platform);
        $connection->method('fetchOne')->willReturn($converted);

        return $connection;
    }
}
