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

use Override;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr\CallLike;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function sprintf;
use function strtolower;

/**
 * new DateTimeZone('Europe/Paris'), date_default_timezone_set('UTC'): a zone named in the code instead of TimeZones,
 * the one place that names them.
 *
 * @implements Rule<CallLike>
 */
final class TimeZoneNameRule implements Rule
{
    #[Override]
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $call = match (true) {
            $node instanceof New_ && $node->class instanceof Name && 'datetimezone' === strtolower($scope->resolveName($node->class)) => 'new DateTimeZone',
            $node instanceof FuncCall && $node->name instanceof Name && 'date_default_timezone_set' === $node->name->toLowerString() => 'date_default_timezone_set',
            default => null,
        };
        $first = null !== $call ? $node->getArgs()[0] ?? null : null;
        if (!$first instanceof Arg || !$first->value instanceof String_) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s(\'%s\') names a zone: read it from TimeZones (system(), app(), user()), or set it in the silarhi_time configuration.', $call, $first->value->value))
                ->identifier('silarhiTime.zoneName')
                ->build(),
        ];
    }
}
