---
title: User time zone
description: Show the dates of a person in their own zone, from their user entity or a provider of your own, in pages and in emails.
sidebar:
    order: 4
---

A person reads in the app zone until the app knows theirs. The `user_*` filters, the `DateFormatter::user*()` methods,
every `DateTimeType` and the EasyAdmin date-time fields follow it. The `app_*` ones do not: a trial that ends on the
15th in Paris ends on the 15th for everyone.

## From the user entity

Implement `UserTimeZoneAwareInterface` on your user: the bundle's `DefaultTimeZoneProvider` reads the logged-in user
from the security token and shows their dates in their zone.

```php
// src/Entity/User.php
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;

class User implements UserInterface, UserTimeZoneAwareInterface
{
    #[ORM\Column(length: 64, nullable: true)]
    private ?string $timeZone = null;

    public function getTimeZone(): ?string
    {
        return $this->timeZone; // "Europe/Berlin", or null for the app zone
    }
}
```

`null`, or an identifier PHP does not know, falls back on the app zone. A form can offer the zones with Symfony's
`TimezoneType`.

## In an email

An email is rendered without the request of its recipient: give the user to read for.

```twig
{{ invoice.paidAt|user_format_datetime(user: recipient) }}
```

```php
$this->dateFormatter->userDateTime($invoice->getPaidAt(), user: $recipient);
$this->timeZones->forUser($recipient); // the DateTimeZone itself
```

Without `user`, the zone is the one of the reader of the current request: in a command or a Messenger handler, there
is none, and the app zone applies.

## A provider of your own

When the zone lives elsewhere (the organization of the user, a site, a header the front end sends), write a
`UserTimeZoneProviderInterface` service: `getTimeZone()` for the reader of the request, `getTimeZoneForUser()` for a
given user. Each returns `null` when it does not know.

```php
// src/Time/OrganizationTimeZoneProvider.php
namespace App\Time;

use App\Entity\User;
use DateTimeZone;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Silarhi\TimeBundle\Zone\UserTimeZoneProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;

final class OrganizationTimeZoneProvider implements UserTimeZoneProviderInterface
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    public function getTimeZone(): ?DateTimeZone
    {
        $user = $this->security->getUser();

        return $user instanceof UserTimeZoneAwareInterface ? $this->getTimeZoneForUser($user) : null;
    }

    public function getTimeZoneForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone
    {
        $zone = $user instanceof User ? $user->getOrganization()?->getTimeZone() ?? $user->getTimeZone() : $user->getTimeZone();

        return null !== $zone ? new DateTimeZone($zone) : null;
    }
}
```

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
    user_timezone_provider: App\Time\OrganizationTimeZoneProvider
```

The provider is also the `UserTimeZoneProviderInterface` autowiring alias, so a service can decorate it.
