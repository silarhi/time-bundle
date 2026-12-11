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

namespace Silarhi\TimeBundle\PHPUnit;

use Attribute;

/**
 * PHP's zone while a test runs, restored after it: on a test class, on a test method, which wins. Needs the
 * TimeZoneExtension in phpunit.xml. Data providers run before it.
 */
#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD)]
final readonly class WithTimeZone
{
    public function __construct(
        public string $timeZone,
    ) {
    }
}
