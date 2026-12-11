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

namespace Silarhi\TimeBundle\Tests\Fixtures\PHPUnit;

use Silarhi\TimeBundle\PHPUnit\WithTimeZone;

#[WithTimeZone('Asia/Tokyo')]
final class InTokyo
{
    #[WithTimeZone('America/New_York')]
    public function inNewYork(): void
    {
    }

    public function inTheZoneOfTheClass(): void
    {
    }

    #[WithTimeZone('Mars/Olympus')]
    public function onMars(): void
    {
    }
}
