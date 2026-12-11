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

namespace Silarhi\TimeBundle\Exception;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use RuntimeException;

use function sprintf;

final class TimeZoneShiftException extends RuntimeException implements ExceptionInterface
{
    public static function unsupportedPlatform(AbstractPlatform $platform): self
    {
        return new self(sprintf('Unable to shift time zones on "%s": only PostgreSQL, MySQL and MariaDB are supported', $platform::class));
    }

    public static function missingZoneTables(string $zone): self
    {
        return new self(sprintf('Unable to convert to "%s": the time zone tables of the server are not loaded (mysql_tzinfo_to_sql), CONVERT_TZ would give NULL', $zone));
    }
}
