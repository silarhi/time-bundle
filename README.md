<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/github/license/silarhi/time-bundle?style=for-the-badge&color=6f42c1&labelColor=1a1a2e">
        <img src="https://img.shields.io/github/license/silarhi/time-bundle?style=for-the-badge&color=6f42c1" alt="License">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/badge/php-%3E%3D8.2-777bb4?style=for-the-badge&labelColor=1a1a2e">
        <img src="https://img.shields.io/badge/php-%3E%3D8.2-777bb4?style=for-the-badge" alt="PHP Version">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/github/actions/workflow/status/silarhi/time-bundle/continuous-integration.yml?style=for-the-badge&label=CI&color=20c997&labelColor=1a1a2e">
        <img src="https://img.shields.io/github/actions/workflow/status/silarhi/time-bundle/continuous-integration.yml?style=for-the-badge&label=CI&color=20c997" alt="CI Status">
    </picture>
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fsilarhi%2Ftime-bundle%2Fbadges%2Fcoverage.json&style=for-the-badge&labelColor=1a1a2e">
        <img src="https://img.shields.io/endpoint?url=https%3A%2F%2Fraw.githubusercontent.com%2Fsilarhi%2Ftime-bundle%2Fbadges%2Fcoverage.json&style=for-the-badge" alt="Coverage">
    </picture>
</p>

<h1 align="center">Time Bundle</h1>

<p align="center">
    <strong>Time zones for Symfony, without a zone written in a template, a controller or a manager again.</strong><br>
    UTC for storage and machines, one app zone for the rules, a user zone for display, and calendar dates never
    converted: Twig filters, form types, the day of the app and a migration to UTC storage.
</p>

<p align="center">
    📖 <a href="https://time-bundle.silarhi.dev"><strong>Documentation</strong></a>
</p>

---

## Features

- **Four kinds of dates**: system (UTC), app (the zone of your rules), user (the zone of the person reading) and
  calendar (a day without time, never converted)
- **Twig filters by kind**: `app_format_date`, `user_format_datetime`, `calendar_format_date`, `iso_date`,
  `iso_datetime`, with no zone and, in the usual case, no pattern in a template
- **The day of the app**: `AppCalendar::today()`, `dayOf()`, `startOfDay()` and `endOfDay()`, right between midnight
  and 2 am and on the days the clocks change
- **Forms**: every `DateTimeType` in the user zone, `AppDayType` for an instant typed as a day
- **The zone of each user**: `UserTimeZoneAwareInterface` on your user entity, read from the security token, or given
  to a filter for an email (`user: recipient`); a resolver of your own when it lives elsewhere
- **EasyAdmin**: every date field in the zone of its kind, from the Doctrine type of its property, with no timezone to
  set field by field
- **UTC storage, when you move**: opt-in UTC types, PHP zone and serializer, and `TimeZoneShift` for the migration of
  the stored dates (PostgreSQL, MySQL, MariaDB)
- **Testable**: a PHPUnit extension that runs the suite in another zone, `#[WithTimeZone]` for one test,
  `mockUserTimeZone()` in kernel tests, `assertSameInstant()` and `assertCalendarDate()`
- **PHPStan rules**: registered by phpstan/extension-installer and off until `silarhiTime.allRules`, they refuse a date
  read from the system clock, midnight of now in PHP's zone, a zone named in the code and an `IntlDateFormatter`
  without a zone
- **twig-cs-fixer rules**: `TimeStandard` refuses the date filters of Twig, which format in PHP's zone, and a date read
  from the system clock in a template
- **Fails loudly**: a zone PHP does not know throws, it never shows a date in another zone
- **Multilingual**: the dates are written in the locale of the request, in its order (`11/12/2026` in French,
  `12/11/2026` in English)
- **Light**: `ext-intl`, `psr/clock` and `symfony/translation-contracts` only; Twig, Form, Serializer and Doctrine are wired when installed

## Requirements

- PHP 8.2+ with `ext-intl`
- Symfony 6.4, 7.x or 8.x: the bundle class is optional, see
  [without the bundle](https://time-bundle.silarhi.dev/getting-started/installation/#without-the-bundle)
- Optional: Twig 3, `symfony/form`, `symfony/serializer`, DoctrineBundle (DBAL 4.5+ for the UTC types),
  `symfony/security-core`, EasyAdmin 4.10+ or 5

## Installation

```bash
composer require silarhi/time-bundle
```

The Flex recipe creates the configuration. Until [it is merged](https://github.com/symfony/recipes-contrib/pull/2148),
or without Flex, create it before `composer require` (and register the bundle without Flex,
[see the docs](https://time-bundle.silarhi.dev/getting-started/installation/)):

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
```

## Quick start

```twig
{{ invoice.dueAt|app_format_date }}            {# a day a rule of the app set #}
{{ document.createdAt|user_format_datetime }}  {# when something happened #}
{{ person.birthDate|calendar_format_date }}    {# a day without time #}
{{ news.publishedAt|iso_datetime }}            {# 2026-12-11T09:30:00Z #}
```

```php
use Silarhi\TimeBundle\Calendar\AppCalendar;

$valid = $offer->getEndDate() >= $this->calendar->today(); // the current day of the app
```

## Documentation

Everything else is on **[time-bundle.silarhi.dev](https://time-bundle.silarhi.dev)**:

- [Installation](https://time-bundle.silarhi.dev/getting-started/installation/) and [the kinds of dates](https://time-bundle.silarhi.dev/getting-started/kinds-of-dates/)
- [Twig](https://time-bundle.silarhi.dev/guides/twig/), [PHP](https://time-bundle.silarhi.dev/guides/php/) and [forms](https://time-bundle.silarhi.dev/guides/forms/) (EasyAdmin included)
- [A user time zone](https://time-bundle.silarhi.dev/guides/user-time-zone/), [EasyAdmin](https://time-bundle.silarhi.dev/guides/forms/#easyadmin)
- [Moving to UTC storage](https://time-bundle.silarhi.dev/guides/utc-storage/), [keeping it consistent](https://time-bundle.silarhi.dev/guides/consistency/) (PHPStan and twig-cs-fixer rules)
- [Testing](https://time-bundle.silarhi.dev/guides/testing/)
- Reference: [configuration](https://time-bundle.silarhi.dev/reference/configuration/), [Twig](https://time-bundle.silarhi.dev/reference/twig/), [services](https://time-bundle.silarhi.dev/reference/services/)

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Release notes are in [CHANGELOG.md](CHANGELOG.md).

## License

Released under the [MIT License](LICENSE).
