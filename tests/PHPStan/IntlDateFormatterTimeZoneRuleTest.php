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
use Silarhi\TimeBundle\PHPStan\IntlDateFormatterTimeZoneRule;

/**
 * @extends RuleTestCase<IntlDateFormatterTimeZoneRule>
 */
final class IntlDateFormatterTimeZoneRuleTest extends RuleTestCase
{
    public function testTheCallsItReports(): void
    {
        $this->analyse([__DIR__ . '/Data/zones.php'], [
            ["IntlDateFormatter without a time zone formats in PHP's zone: use DateFormatter, or pass a zone of TimeZones.", 17],
            ["IntlDateFormatter without a time zone formats in PHP's zone: use DateFormatter, or pass a zone of TimeZones.", 18],
            ["IntlDateFormatter without a time zone formats in PHP's zone: use DateFormatter, or pass a zone of TimeZones.", 21],
            ["IntlDateFormatter without a time zone formats in PHP's zone: use DateFormatter, or pass a zone of TimeZones.", 22],
            ["IntlDateFormatter without a time zone formats in PHP's zone: use DateFormatter, or pass a zone of TimeZones.", 24],
        ]);
    }

    #[Override]
    protected function getRule(): Rule
    {
        return new IntlDateFormatterTimeZoneRule();
    }
}
