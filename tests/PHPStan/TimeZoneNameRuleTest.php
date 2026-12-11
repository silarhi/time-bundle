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

namespace Silarhi\TimeBundle\Tests\PHPStan;

use Override;
use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Silarhi\TimeBundle\PHPStan\TimeZoneNameRule;

/**
 * @extends RuleTestCase<TimeZoneNameRule>
 */
final class TimeZoneNameRuleTest extends RuleTestCase
{
    public function testTheCallsItReports(): void
    {
        $this->analyse([__DIR__ . '/Data/zones.php'], [
            ["new DateTimeZone('Europe/Paris') names a zone: read it from TimeZones (system(), app(), user()), or set it in the silarhi_time configuration.", 11],
            ["new DateTimeZone('UTC') names a zone: read it from TimeZones (system(), app(), user()), or set it in the silarhi_time configuration.", 12],
            ["date_default_timezone_set('UTC') names a zone: read it from TimeZones (system(), app(), user()), or set it in the silarhi_time configuration.", 15],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new TimeZoneNameRule();
    }
}
