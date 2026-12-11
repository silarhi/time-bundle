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

namespace Silarhi\TimeBundle\Tests\Fixtures;

use Override;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Symfony\Component\Security\Core\User\UserInterface;

final readonly class User implements UserInterface, UserTimeZoneAwareInterface
{
    public function __construct(
        private ?string $timeZone,
    ) {
    }

    #[Override]
    public function getTimeZone(): ?string
    {
        return $this->timeZone;
    }

    #[Override]
    public function getRoles(): array
    {
        return ['ROLE_USER'];
    }

    #[Override]
    public function getUserIdentifier(): string
    {
        return 'user';
    }

    // Declared by UserInterface on Symfony 6.4 and 7.x, no longer on 8.x
    public function eraseCredentials(): void
    {
    }
}
