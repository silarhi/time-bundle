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
use TwigCsFixer\Standard\StandardInterface;

/**
 * The twig-cs-fixer rules of the Time Bundle, all at once; they lint and fix nothing, so the config allows them:
 *
 *     $ruleset->addStandard(new TimeStandard());
 *     $config->allowNonFixableRules();
 */
final class TimeStandard implements StandardInterface
{
    #[Override]
    public function getRules(): array
    {
        return [
            new PhpZoneFilterRule(),
            new ClocklessDateRule(),
        ];
    }
}
