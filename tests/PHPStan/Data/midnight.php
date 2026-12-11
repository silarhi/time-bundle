<?php

namespace Silarhi\TimeBundle\Tests\PHPStan\Data;

use DateTimeImmutable;
use Psr\Clock\ClockInterface;

function midnight(ClockInterface $clock, DateTimeImmutable $day): void
{
    $clock->now()->setTime(0, 0);
    DateTimeImmutable::createFromInterface($clock->now())->setTime(0, 0, 0);
    $clock->now()->modify('today');
    $clock->now()->modify('tomorrow');
    $clock->now()->setTime(8, 0);
    $clock->now()->modify('+1 day');
    $day->setTime(0, 0);
    $day->modify('today');
}
