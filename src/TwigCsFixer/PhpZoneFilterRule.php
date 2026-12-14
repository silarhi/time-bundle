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

namespace Silarhi\TimeBundle\TwigCsFixer;

use Override;

use function sprintf;

use Twig\Environment;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Node;
use TwigCsFixer\Rules\Node\AbstractNodeRule;

/**
 * The date filters of Twig and twig/intl-extra format in Twig's zone, PHP's unless twig.date.timezone sets one.
 */
final class PhpZoneFilterRule extends AbstractNodeRule
{
    private const ADVICE = [
        'date' => 'app_format_*, user_format_*, calendar_format_date, iso_date or iso_datetime',
        'format_date' => 'app_format_date or user_format_date (calendar_format_date for a calendar value)',
        'format_datetime' => 'app_format_datetime or user_format_datetime',
        'format_time' => 'app_format_time or user_format_time',
    ];

    #[Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        if (!$node instanceof FilterExpression) {
            return $node;
        }

        $filter = TwigNames::filter($node);
        if (isset(self::ADVICE[$filter])) {
            $this->addError(
                sprintf('The %s filter formats in Twig\'s zone (twig.date.timezone, else PHP\'s): use %s.', $filter, self::ADVICE[$filter]),
                $node,
                $filter,
            );
        }

        return $node;
    }
}
