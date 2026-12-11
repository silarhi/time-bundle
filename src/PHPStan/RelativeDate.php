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
use PHPStan\Analyser\Scope;

use function str_starts_with;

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
    public static function readsTheClock(array $args, Scope $scope): bool
    {
        $first = $args[0] ?? null;
        if (null === $first) {
            return true;
        }

        if (!$first instanceof Arg) {
            return false;
        }

        // A literal, a constant or a concatenation of them: what PHPStan knows of the value
        foreach ($scope->getType($first->value)->getConstantStrings() as $string) {
            if (self::isRelative($string->getValue())) {
                return true;
            }
        }

        return false;
    }

    /** A date relative to now: "today", "-90 days", "10:00", "next monday"; not "2026-12-11" nor "@1765445400" */
    public static function isRelative(string $date): bool
    {
        $parsed = date_parse($date);

        return 0 === $parsed['error_count'] && false === $parsed['year'] && !str_starts_with($date, '@');
    }

    /** A date that sets midnight in the zone of the date it modifies: "today", "midnight", "tomorrow", "today +1 day" */
    public static function isMidnight(string $date): bool
    {
        $parsed = date_parse($date);

        return 0 === $parsed['error_count'] && false === $parsed['year'] && 0 === $parsed['hour'] && 0 === $parsed['minute'];
    }
}
