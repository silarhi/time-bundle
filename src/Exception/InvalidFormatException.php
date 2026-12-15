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

use InvalidArgumentException;

use function sprintf;

final class InvalidFormatException extends InvalidArgumentException implements ExceptionInterface
{
    public static function noPatternFor(string $format, string $locale): self
    {
        return new self(sprintf('Unable to write the format "%s" in the locale "%s": it has no pattern for this locale or its language, and no skeleton', $format, $locale));
    }
}
