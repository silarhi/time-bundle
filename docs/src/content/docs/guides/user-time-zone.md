---
title: User time zone
description: Show the dates of a person in their own zone with a UserTimeZoneProviderInterface service.
sidebar:
    order: 4
---

Until the app knows better, a person reads in the app zone. A `UserTimeZoneProviderInterface` service gives the zone
of the person reading: a preference of theirs, of their organization, of their site. It returns `null` when it does
not know, and the app zone applies.

```php
// src/Time/UserTimeZoneProvider.php
namespace App\Time;

use App\Entity\User;
use DateTimeZone;
use Silarhi\TimeBundle\Zone\UserTimeZoneProviderInterface;
use Symfony\Bundle\SecurityBundle\Security;

final class UserTimeZoneProvider implements UserTimeZoneProviderInterface
{
    public function __construct(
        private readonly Security $security,
    ) {
    }

    public function getTimeZone(): ?DateTimeZone
    {
        $user = $this->security->getUser();

        return $user instanceof User && null !== $user->getTimeZone() ? new DateTimeZone($user->getTimeZone()) : null;
    }
}
```

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
    user_timezone_provider: App\Time\UserTimeZoneProvider
```

The `user_*` filters, the `DateFormatter::user*()` methods and every `DateTimeType` follow it. The `app_*` ones do not:
a trial that ends on the 15th in Paris ends on the 15th for everyone.

## Emails and commands

An email or a command has no user in the security token. A provider that reads one returns `null` there, and the app
zone applies; to write an email in its recipient's zone, format its dates before rendering it, or keep the recipient
in a service the provider reads.
