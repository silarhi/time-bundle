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

namespace Silarhi\TimeBundle\PHPUnit;

use DateTimeZone;
use Override;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;

/**
 * Wraps the resolver of the app in the test environment (framework.test): once mock() is called, every user reads
 * in the zone given, null meaning none, the app zone. A new kernel starts without it.
 */
final class MockUserTimeZoneResolver implements UserTimeZoneResolverInterface
{
    private bool $mocked = false;

    private ?DateTimeZone $zone = null;

    public function __construct(
        private readonly UserTimeZoneResolverInterface $inner,
    ) {
    }

    public function mock(?DateTimeZone $zone): void
    {
        $this->mocked = true;
        $this->zone = $zone;
    }

    #[Override]
    public function resolve(): ?DateTimeZone
    {
        return $this->mocked ? $this->zone : $this->inner->resolve();
    }

    #[Override]
    public function resolveForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone
    {
        return $this->mocked ? $this->zone : $this->inner->resolveForUser($user);
    }
}
