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

namespace Silarhi\TimeBundle\PHPStan;

use function date_parse;

use PhpParser\Node\Arg;
use PhpParser\Node\Scalar\String_;

/**
 * Whether a date string a call is given depends on "now": "today", "-90 days", "10:00", "next monday" have no year,
 * an absolute date has one.
 *
 * @internal
 */
final class RelativeDate
{
    /**
     * @param array<Arg|\PhpParser\Node\VariadicPlaceholder> $args
     */
    public static function readsTheClock(array $args): bool
    {
        $first = $args[0] ?? null;
        if (null === $first) {
            return true;
        }

        if (!$first instanceof Arg || !$first->value instanceof String_) {
            return false;
        }

        $date = date_parse($first->value->value);

        return 0 === $date['error_count'] && false === $date['year'];
    }
}
