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
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function strtolower;

/**
 * An IntlDateFormatter without a time zone formats in PHP's zone, which the php.ini decides.
 *
 * @implements Rule<CallLike>
 */
final class IntlDateFormatterTimeZoneRule implements Rule
{
    // locale, dateType, timeType, timezone
    private const TIME_ZONE_POSITION = 3;

    #[Override]
    public function getNodeType(): string
    {
        return CallLike::class;
    }

    #[Override]
    public function processNode(Node $node, Scope $scope): array
    {
        $builds = match (true) {
            $node instanceof New_, $node instanceof StaticCall => $node->class instanceof Name && 'intldateformatter' === strtolower($scope->resolveName($node->class))
                && ($node instanceof New_ || ($node->name instanceof Identifier && 'create' === $node->name->toLowerString())),
            $node instanceof FuncCall => $node->name instanceof Name && 'datefmt_create' === $node->name->toLowerString(),
            default => false,
        };
        if (!$builds || $node->isFirstClassCallable() || $this->hasTimeZone($node->getArgs())) {
            return [];
        }

        return [
            RuleErrorBuilder::message('IntlDateFormatter without a time zone formats in PHP\'s zone: use DateFormatter, or pass a zone of TimeZones.')
                ->identifier('silarhiTime.intlZone')
                ->build(),
        ];
    }

    /**
     * @param array<Arg> $args
     */
    private function hasTimeZone(array $args): bool
    {
        foreach ($args as $position => $arg) {
            $named = $arg->name?->toLowerString();
            if ('timezone' === $named || (null === $named && self::TIME_ZONE_POSITION === $position)) {
                return !$arg->value instanceof ConstFetch || 'null' !== $arg->value->name->toLowerString();
            }
        }

        return false;
    }
}
