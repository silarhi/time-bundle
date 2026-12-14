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

use function is_string;

use Twig\Node\Expression\FilterExpression;

/**
 * @internal
 */
final class TwigNames
{
    public static function filter(FilterExpression $node): string
    {
        // Twig 3.12+ sets the name on the node; before, it is the value of its "filter" node
        $name = $node->hasAttribute('name') ? $node->getAttribute('name') : $node->getNode('filter')->getAttribute('value');

        return is_string($name) ? $name : '';
    }
}
