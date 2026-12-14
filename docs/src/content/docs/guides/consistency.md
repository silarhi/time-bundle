---
title: Keeping it consistent
description: PHPStan rules that refuse a date read from the system clock, a zone named in the code and a zone-less IntlDateFormatter, and twig-cs-fixer rules that refuse the date filters of Twig.
sidebar:
    order: 6
---

Once an app has moved its dates, three checks keep it there: PHPStan for the PHP, twig-cs-fixer for the templates, and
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
variable or a constant (`$this->timeZones->system()`) is not reported, nor a formatter given one.

An app that moves step by step turns on the rules it is ready for (`allRules: true, intlZone: false`), or ignores an
identifier where it has not moved yet, such as its tests, which build dates from literals on purpose:

```yaml
parameters:
    ignoreErrors:
        - identifier: silarhiTime.zoneName
          path: tests/*
```

## Templates

PHPStan does not read Twig: the bundle ships [twig-cs-fixer](https://github.com/VincentLanglet/Twig-CS-Fixer) rules
(3.6+) for the templates. They lint and fix nothing, and twig-cs-fixer skips such rules without a word until the config
allows them:

```php
// .twig-cs-fixer.php
use Silarhi\TimeBundle\TwigCsFixer\TimeStandard;
use TwigCsFixer\Config\Config;
use TwigCsFixer\Ruleset\Ruleset;
use TwigCsFixer\Standard\TwigCsFixer;

$ruleset = new Ruleset();
$ruleset->addStandard(new TwigCsFixer());
$ruleset->addStandard(new TimeStandard());
// or one by one, with addRule(): PhpZoneFilterRule, ClocklessDateRule

return (new Config())
    ->setRuleset($ruleset)
    ->allowNonFixableRules();
```

| Rule                | Reports                                                                                                                                                                                                        |
| ------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| `PhpZoneFilterRule` | the `date` filter of Twig, `format_date`, `format_datetime` and `format_time` of twig/intl-extra: they format in Twig's zone, PHP's unless `twig.date.timezone` sets one                                       |
| `ClocklessDateRule` | `date()`, `date('-90 days')`, `'today'\|app_format_date`, `'now'\|date_modify('+1 day')`: a date read from the system clock, which a test cannot freeze, in PHP's zone; `app_today()` gives the day of the app |

An absolute date (`'2026-12-11'|calendar_format_date`, `date('2026-12-11')`) and a date given by the controller
(`date(post.publishedAt)`) are not reported. Twig has no `now`: the controller passes it, read from the clock.

A template that keeps a filter on purpose, such as a timestamp, which has no zone, ignores the rule on its line:

```twig
{# twig-cs-fixer-disable-next-line PhpZoneFilter.date #}
{{ post.publishedAt|date('U') }}
```

`PhpZoneFilter` alone ignores every filter of the rule, `ClocklessDate` the other rule.

Without twig-cs-fixer, a `git grep` in CI refuses the same filters:

```yaml
# .github/workflows/ci.yml
- name: Twig dates
  run: |
      if git grep -nE '\|(date|format_date|format_datetime|format_time)\b' -- templates; then
          echo "A date filter above: use app_format_*, user_format_*, calendar_format_date, iso_date or iso_datetime"
          exit 1
      fi
```
