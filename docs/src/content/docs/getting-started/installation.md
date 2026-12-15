---
title: Installation
description: Install the Time Bundle in a Symfony application, set the zone of the app and format a first date.
sidebar:
    order: 1
---

## Requirements

- PHP 8.2+ with `ext-intl`
- Symfony 6.4, 7.x or 8.x; without a kernel, `TimeZones`, `AppCalendar` and `DateFormatter` need nothing but
  `psr/clock` and `symfony/translation-contracts`: see [without the bundle](#without-the-bundle)
- Optional: Twig 3 for the [filters](/guides/twig/), `symfony/form` for the [form types](/guides/forms/),
  `symfony/serializer` and DoctrineBundle for [UTC storage](/guides/utc-storage/) (DBAL 4.5+ for the UTC types),
  `symfony/security-core` for [the zone of the logged-in user](/guides/user-time-zone/), EasyAdmin 4.10+ or 5 for
  [its date fields](/guides/forms/#easyadmin), PHPUnit 11.5+ for [the test helpers](/guides/testing/),
  PHPStan 2 for [its rules](/guides/consistency/#phpstan), twig-cs-fixer 3.6+ for
  [those of the templates](/guides/consistency/#templates)

## Installation

### With Symfony Flex

```bash
composer require silarhi/time-bundle
```

The recipe registers the bundle and creates `config/packages/silarhi_time.yaml`: set its `app_timezone` (see
[Configuration](#configuration)).

:::caution[Until the recipe is merged]
The recipe is [in review](https://github.com/symfony/recipes-contrib/pull/2148). Until then, Flex registers the bundle
but creates no configuration, so `composer require` stops at `cache:clear` on the missing `app_timezone`: create
`config/packages/silarhi_time.yaml` ([Configuration](#configuration)) before running it.
:::

### Without Symfony Flex

```bash
composer require silarhi/time-bundle
```

Create `config/packages/silarhi_time.yaml` ([Configuration](#configuration)) and register the bundle:

```php
// config/bundles.php
return [
    // ...
    Silarhi\TimeBundle\TimeBundle::class => ['all' => true],
];
```

## Configuration

The bundle needs one setting, the zone of the rules of your app: its days, periods, deadlines and crons.

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
```

The dates are written in the locale of the request, else `framework.default_locale`; the
[configuration reference](/reference/configuration/) lists the other options.

## A first date

```twig
{{ invoice.dueAt|app_format_date }}            {# 15/01/2027 #}
{{ document.createdAt|user_format_datetime }}  {# 11/12/2026 10:30 #}
{{ person.birthDate|calendar_format_date }}    {# 02/05/1990 #}
```

Each filter is a [kind of date](/getting-started/kinds-of-dates/): read that page before moving the templates of an
existing app.

## Without the bundle

The services are plain objects: an application without the framework builds them by hand.

```php
use Silarhi\TimeBundle\Calendar\AppCalendar;
use Silarhi\TimeBundle\Form\Extension\DateTimeTypeExtension;
use Silarhi\TimeBundle\Form\Type\AppDayType;
use Silarhi\TimeBundle\Format\DateFormatter;
use Silarhi\TimeBundle\Twig\TimeExtension;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\Form\Forms;

$zones = new TimeZones('Europe/Paris', new UserTimeZoneResolver($tokenStorage)); // or null without security
$calendar = new AppCalendar($zones, new NativeClock()); // any PSR-20 clock
$formatter = new DateFormatter($zones, 'fr');

$twig->addExtension(new TimeExtension($formatter, $calendar));

$formFactory = Forms::createFormFactoryBuilder()
    ->addTypeExtension(new DateTimeTypeExtension($zones))
    ->addType(new AppDayType($zones))
    ->getFormFactory();
```
