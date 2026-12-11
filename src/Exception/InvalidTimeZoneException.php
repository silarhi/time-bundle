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

use function get_debug_type;

use InvalidArgumentException;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;

use function sprintf;

use Throwable;

final class InvalidTimeZoneException extends InvalidArgumentException implements ExceptionInterface
{
    public static function unknown(string $zone, ?UserTimeZoneAwareInterface $user = null, ?Throwable $previous = null): self
    {
        return new self($user instanceof UserTimeZoneAwareInterface
            ? sprintf('Unable to read the time zone "%s" of the %s user: it is not a time zone identifier PHP knows', $zone, get_debug_type($user))
            : sprintf('Unable to read the time zone "%s": it is not a time zone identifier PHP knows', $zone), 0, $previous);
    }
}
