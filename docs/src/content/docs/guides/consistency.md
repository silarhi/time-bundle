---
title: Keeping it consistent
description: PHPStan rules that refuse a date read from the system clock, a zone named in the code and a zone-less IntlDateFormatter, and a CI check for the Twig date filters.
sidebar:
    order: 6
---

Once an app has moved its dates, three checks keep it there: PHPStan for the PHP, a `git grep` for the templates, and
the test suite run in [a zone far from UTC](/guides/testing/#run-the-suite-in-a-zone-far-from-utc).

## PHPStan

The bundle ships PHPStan rules (PHPStan 2). With
[phpstan/extension-installer](https://github.com/phpstan/extension-installer) they are registered on install, and off:
an app turns them on once it has moved its dates, all at once or one by one.

```yaml
# phpstan.neon
parameters:
    silarhiTime:
        allRules: true
        # or one by one: clock, midnight, zoneName, intlZone
```

Without the installer, include the extension first:

```yaml
includes:
    - vendor/silarhi/time-bundle/extension.neon
```

| Identifier             | Reports                                                                                                                                                                                                                 |
| ---------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `silarhiTime.clock`    | `new DateTimeImmutable()`, `new DateTime('today')`, `time()`, `date()`, `strtotime()`, `mktime()`, `gmdate()` without timestamp, `date_create()`: the system clock or PHP's zone, but inside a clock (`ClockInterface`) |
| `silarhiTime.midnight` | `$clock->now()->setTime(0, 0)`, `->modify('today')`, also through `createFromInterface()`: midnight of now in PHP's zone, not in the app zone                                                                           |
| `silarhiTime.zoneName` | `new DateTimeZone('Europe/Paris')`, `date_default_timezone_set('UTC')`: a zone named in the code                                                                                                                        |
| `silarhiTime.intlZone` | `new IntlDateFormatter()`, `IntlDateFormatter::create()` or `datefmt_create()` without a time zone                                                                                                                      |

A date string relative to now (`'today'`, `'-90 days'`, `'10:00'`, `'next monday'`) reads the clock as much as no
argument does, written in place or held in a constant (`new DateTimeImmutable(self::PERIOD)`); an absolute one
(`'2026-12-11'`, `'@1765445400'`) does not. `silarhiTime.midnight` only reports midnight taken straight from a clock:
`setTime(0, 0)` on a date that is already a day is no mistake. A zone read from a
variable or a constant (`TimeZones::SYSTEM`) is not reported, nor a formatter given one.

An app that moves step by step turns on the rules it is ready for (`allRules: true, intlZone: false`), or ignores an
identifier where it has not moved yet, such as its tests, which build dates from literals on purpose:

```yaml
parameters:
    ignoreErrors:
        - identifier: silarhiTime.zoneName
          path: tests/*
```

## Templates

PHPStan does not read Twig: a `git grep` refuses a date filter that is not of its kind. Run it in CI next to the
tests:

```yaml
# .github/workflows/ci.yml
- name: Twig dates
  run: |
      if git grep -nE '\|(date|format_date|format_datetime|format_time)\b' -- templates; then
          echo "A date filter above: use app_format_*, user_format_*, calendar_format_date, iso_date or iso_datetime"
          exit 1
      fi
```
