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

use PHPStan\Analyser\Scope;

/**
 * A class that implements a clock (PSR-20, which Symfony's extends): the one place that reads the system clock.
 *
 * @internal
 */
final class ClockClass
{
    public static function isIn(Scope $scope): bool
    {
        return true === $scope->getClassReflection()?->implementsInterface(\Psr\Clock\ClockInterface::class);
    }
}
