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

namespace Silarhi\TimeBundle\Doctrine\Migration;

use function array_map;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;

use function implode;

use Silarhi\TimeBundle\Exception\TimeZoneShiftException;
use Silarhi\TimeBundle\Zone\TimeZones;

use function sprintf;

/**
 * The SQL of a migration that moves the instants stored as wall times of one zone to another, the day an app turns on
 * the UTC types: `$this->addSql(TimeZoneShift::sql($this->platform, 'api_usage', ['created_at'], 'Europe/Paris', 'UTC'))`
 * in up(), the zones swapped in down(). The hour that exists twice at the end of the summer is read as winter time.
 *
 * MySQL and MariaDB only know a zone name once its tables are loaded (mysql_tzinfo_to_sql): without them CONVERT_TZ
 * gives NULL and the column would be emptied. Call assertSupported() in preUp() and preDown().
 */
final class TimeZoneShift
{
    /**
     * @param non-empty-list<string> $columns
     */
    public static function sql(AbstractPlatform $platform, string $table, array $columns, string $from, string $to): string
    {
        self::assertZone($from);
        self::assertZone($to);
        $from = $platform->quoteStringLiteral($from);
        $to = $platform->quoteStringLiteral($to);

        $shift = match (true) {
            $platform instanceof PostgreSQLPlatform => static fn (string $column): string => sprintf('(%1$s AT TIME ZONE %2$s) AT TIME ZONE %3$s', $column, $from, $to),
            $platform instanceof AbstractMySQLPlatform => static fn (string $column): string => sprintf('CONVERT_TZ(%s, %s, %s)', $column, $from, $to),
            default => throw TimeZoneShiftException::unsupportedPlatform($platform),
        };

        return sprintf('UPDATE %s SET %s', $platform->quoteSingleIdentifier($table), implode(', ', array_map(
            static fn (string $column): string => sprintf('%1$s = %2$s', $platform->quoteSingleIdentifier($column), $shift($platform->quoteSingleIdentifier($column))),
            $columns,
        )));
    }

    /** Refuses a MySQL or MariaDB server that would turn every date into NULL: its zone tables are not loaded */
    public static function assertSupported(Connection $connection, string $zone): void
    {
        self::assertZone($zone);
        $platform = $connection->getDatabasePlatform();
        if (!$platform instanceof AbstractMySQLPlatform) {
            return;
        }

        if (null === $connection->fetchOne(sprintf("SELECT CONVERT_TZ('2026-01-01 00:00:00', 'UTC', %s)", $platform->quoteStringLiteral($zone)))) {
            throw TimeZoneShiftException::missingZoneTables($zone);
        }
    }

    private static function assertZone(string $zone): void
    {
        TimeZones::create($zone);
    }
}
