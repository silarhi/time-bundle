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
use Override;
use Silarhi\TimeBundle\Exception\InvalidTimeZoneException;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

/**
 * The zone of the user entity (UserTimeZoneAwareInterface): the logged-in user for resolve(), read from the security
 * token, any user for resolveForUser(). A null token storage (no symfony/security-core): nobody is logged in, and
 * resolve() gives null.
 */
final readonly class UserTimeZoneResolver implements UserTimeZoneResolverInterface
{
    public function __construct(
        private ?TokenStorageInterface $tokenStorage,
    ) {
    }

    #[Override]
    public function resolve(): ?DateTimeZone
    {
        $user = $this->tokenStorage?->getToken()?->getUser();

        return $user instanceof UserTimeZoneAwareInterface ? $this->resolveForUser($user) : null;
    }

    /**
     * @throws InvalidTimeZoneException when the user has a zone PHP does not know
     */
    #[Override]
    public function resolveForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone
    {
        $zone = $user->getTimeZone();

        return null !== $zone ? TimeZones::create($zone, $user) : null;
    }
}
