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

use function in_array;
use function is_string;

use Override;
use Silarhi\TimeBundle\PHPStan\RelativeDate;

use function sprintf;

use Twig\Environment;
use Twig\Node\Expression\ConstantExpression;
use Twig\Node\Expression\FilterExpression;
use Twig\Node\Expression\FunctionExpression;
use Twig\Node\Node;
use TwigCsFixer\Rules\Node\AbstractNodeRule;

/**
 * date(), date('-1 day'), 'now'|app_format_date: the system clock, which a test cannot freeze, and PHP's zone.
 */
final class ClocklessDateRule extends AbstractNodeRule
{
    private const ADVICE = 'reads the system clock: pass now from the clock (ClockInterface::now()), today from app_today()';

    // the filters that turn a string into a date
    private const DATE_FILTERS = [
        'date',
        'date_modify',
        'format_date',
        'format_datetime',
        'format_time',
        'app_format_date',
        'app_format_datetime',
        'app_format_time',
        'user_format_date',
        'user_format_datetime',
        'user_format_time',
        'calendar_format_date',
        'iso_date',
        'iso_datetime',
    ];

    #[Override]
    public function enterNode(Node $node, Environment $env): Node
    {
        if ($node instanceof FunctionExpression && 'date' === $node->getAttribute('name')) {
            $arguments = $node->getNode('arguments');
            $date = match (true) {
                $arguments->hasNode('0') => $arguments->getNode('0'),
                $arguments->hasNode('date') => $arguments->getNode('date'),
                default => null,
            };

            if (!$date instanceof Node) {
                $this->addError(sprintf('date() %s.', self::ADVICE), $node);
            } elseif (null !== $relative = $this->relative($date)) {
                $this->addError(sprintf('date(\'%s\') %s.', $relative, self::ADVICE), $node);
            }
        }

        if ($node instanceof FilterExpression && in_array($filter = TwigNames::filter($node), self::DATE_FILTERS, true)
            && null !== $relative = $this->relative($node->getNode('node'))) {
            $this->addError(sprintf('\'%s\'|%s %s.', $relative, $filter, self::ADVICE), $node);
        }

        return $node;
    }

    /** The date string written in place, when it is relative to now */
    private function relative(Node $date): ?string
    {
        if (!$date instanceof ConstantExpression) {
            return null;
        }

        $value = $date->getAttribute('value');

        return is_string($value) && RelativeDate::isRelative($value) ? $value : null;
    }
}
