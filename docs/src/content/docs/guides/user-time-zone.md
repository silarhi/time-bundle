---
title: User time zone
description: Show the dates of a person in their own zone, from their user entity or a resolver of your own, in pages and in emails.
sidebar:
    order: 4
---

A person reads in the app zone until the app knows theirs. The `user_*` filters, the `DateFormatter::user*()` methods,
every `DateTimeType` and the EasyAdmin date-time fields follow it. The `app_*` ones do not: a trial that ends on the
15th in Paris ends on the 15th for everyone.

## From the user entity

Implement `UserTimeZoneAwareInterface` on your user: the bundle's `UserTimeZoneResolver` reads the logged-in user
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

`null` means the user has no zone of their own: they read in the app zone. A zone PHP does not know is a bug, and fails
loudly: `TimeZones::user()` and `forUser()` throw an `InvalidTimeZoneException` that names the zone and the user class,
instead of showing the dates in another zone. Offer the zones with Symfony's `TimezoneType`, which only gives valid
identifiers.

If the zone of a user is a little more than a column, the entity is often the place for it:

```php
public function getTimeZone(): ?string
{
    return $this->timeZone ?? $this->organization?->getTimeZone();
}
```

## In an email

An email is rendered without the request of its recipient: give the user to read for.

```twig
{{ invoice.paidAt|user_format_datetime(user: recipient) }}
```

```php
$this->dateFormatter->userDateTimeFor($invoice->getPaidAt(), $recipient);
$this->timeZones->forUser($recipient); // the DateTimeZone itself
```

Without `user`, the zone is the one of the reader of the current request: in a command or a Messenger handler, there
is none, and the app zone applies.

`user` gives the zone, not the language: the dates are written in the locale of the email,
`TemplatedEmail::locale()`, or of the code in `LocaleSwitcher::runWithLocale()`.

```php
$email = (new TemplatedEmail())
    ->htmlTemplate('emails/invoice_paid.html.twig')
    ->locale($recipient->getLocale())
    ->context(['invoice' => $invoice, 'recipient' => $recipient]);
```

## A resolver of your own

When the zone does not come from the user entity (a site, a header the front end sends), write a
`UserTimeZoneResolverInterface` service. Its two methods answer the two questions every date asks:

- `resolve()`: the zone of the reader of the current request;
- `resolveForUser(UserTimeZoneAwareInterface $user)`: the zone of a given user, such as an email's recipient.

Each returns `null` when the person has no zone of their own, and the app zone applies.

```php
// src/Time/SiteTimeZoneResolver.php
namespace App\Time;

use App\Site\CurrentSite;
use DateTimeZone;
use Silarhi\TimeBundle\Zone\UserTimeZoneAwareInterface;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolverInterface;

final class SiteTimeZoneResolver implements UserTimeZoneResolverInterface
{
    public function __construct(
        private readonly CurrentSite $currentSite,
        private readonly UserTimeZoneResolver $userTimeZoneResolver,
    ) {
    }

    public function resolve(): ?DateTimeZone
    {
        return $this->userTimeZoneResolver->resolve() ?? $this->currentSite->getTimeZone();
    }

    public function resolveForUser(UserTimeZoneAwareInterface $user): ?DateTimeZone
    {
        return $this->userTimeZoneResolver->resolveForUser($user);
    }
}
```

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
    user_timezone_resolver: App\Time\SiteTimeZoneResolver
```

The resolver is also the `UserTimeZoneResolverInterface` autowiring alias. A service that does not exist, or that is
not a `UserTimeZoneResolverInterface`, stops the container from building.
