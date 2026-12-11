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

namespace Silarhi\TimeBundle\Zone;

use DateTimeZone;

use function in_array;

use Override;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * The zone of the logged-in user when it implements UserTimeZoneAwareInterface. Without symfony/security-core, nobody
 * is logged in: only getTimeZoneForUser() answers.
 */
final readonly class DefaultTimeZoneProvider implements UserTimeZoneProviderInterface
{
    public function __construct(
        private ?TokenStorageInterface $tokenStorage = null,
    ) {
    }

    #[Override]
    public function getTimeZone(): ?DateTimeZone
    {
        $user = $this->tokenStorage?->getToken()?->getUser();

        return $user instanceof UserTimeZoneAwareInterface ? $this->getTimeZoneForUser($user) : null;
    }

    #[Override]
    public function getTimeZoneForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone
    {
        $zone = $user->getTimeZone();

        return null !== $zone && in_array($zone, DateTimeZone::listIdentifiers(), true) ? new DateTimeZone($zone) : null;
    }
}
