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

namespace Silarhi\TimeBundle\Tests\TwigCsFixer;

use Silarhi\TimeBundle\TwigCsFixer\PhpZoneFilterRule;
use TwigCsFixer\Test\AbstractRuleTestCase;

final class PhpZoneFilterRuleTest extends AbstractRuleTestCase
{
    public function testTheFiltersItReports(): void
    {
        $this->checkRule(new PhpZoneFilterRule(), [
            'PhpZoneFilter.date:1' => "The date filter formats in Twig's zone (twig.date.timezone, else PHP's): use app_format_*, user_format_*, calendar_format_date, iso_date or iso_datetime.",
            'PhpZoneFilter.date:2' => "The date filter formats in Twig's zone (twig.date.timezone, else PHP's): use app_format_*, user_format_*, calendar_format_date, iso_date or iso_datetime.",
            'PhpZoneFilter.format_date:3' => "The format_date filter formats in Twig's zone (twig.date.timezone, else PHP's): use app_format_date or user_format_date (calendar_format_date for a calendar value).",
            'PhpZoneFilter.format_datetime:4' => "The format_datetime filter formats in Twig's zone (twig.date.timezone, else PHP's): use app_format_datetime or user_format_datetime.",
            'PhpZoneFilter.format_time:5' => "The format_time filter formats in Twig's zone (twig.date.timezone, else PHP's): use app_format_time or user_format_time.",
        ]);
    }
}
