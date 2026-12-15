# CLAUDE.md

Time Bundle gives a Symfony app four kinds of dates (system UTC, app zone, user zone, calendar) and the code that keeps
them apart: services, Twig filters, form types, opt-in UTC storage and a migration helper. Born in CerfaHub
(`~/Sites/silarhi/cerfahub.fr`, spec `docs/superpowers/specs/2026-12-11-time-zones-design.md`), sized for the Locades
apps, Airbus MMS and Docland, by-night.fr and offre-parrainages.fr.

## Tech Stack

- PHP 8.2+, Symfony 6.4 / 7.x / 8.x, `ext-intl`; the only runtime dependencies are `psr/clock` and
  `symfony/translation-contracts` (`DateFormatter` is `LocaleAwareInterface`): `TimeZones`, `AppCalendar` and
  `DateFormatter` work without a container, and a kernel that loads `TimeBundle` has `config`,
  `dependency-injection` and `http-kernel` (dev dependencies, `conflict` below 6.4)
- Optional, wired when installed: Twig 3, Form, EasyAdmin 4.10+ / 5, security-core, Serializer (`serializer` bundle on 8.2+, `framework.serializer` before),
  DoctrineBundle; `TimeZoneShift` needs DBAL 3.6+, `doctrine_utc_types` DBAL 4.5+ (its UTC types); twig-cs-fixer 3.6+
  for the rules of `TwigCsFixer/`
- No PHP 8.3+ syntax: untyped class constants, `(new X())->`, no readonly anonymous class

## Repository Structure

```
src/
├── Zone/            # TimeZones (the only place that names a zone), UserTimeZoneAwareInterface (the user entity),
│                    #   UserTimeZoneResolverInterface and UserTimeZoneResolver (the security token)
├── Clock/           # NativeClock: the system clock, when the app has no "clock" service (no symfony/clock)
├── DependencyInjection/ # CheckUserTimeZoneResolverPass: refuses a user_timezone_resolver that is not one; ClockPass:
│                    #   the "clock" of the app in place of NativeClock when it has one;
│                    #   MockUserTimeZoneResolverPass: wraps the resolver in MockUserTimeZoneResolver (framework.test)
├── Calendar/        # AppCalendar: today(), dayOf(), startOfDay(), endOfDay(); get(), set by TimeBundle::boot()
├── Format/          # DateFormatter: app*, user*, calendarDate(), isoDate(), isoDateTime(); format names (a pattern, a
│                    #   skeleton or patterns by locale, in the locale of the request: kernel.locale_aware) or ICU patterns
├── Twig/            # TimeExtension
├── PHPUnit/         # TimeZoneExtension + #[WithTimeZone] (TimeZoneSwitcher, two event subscribers; app_timezone: the
│                    #   AppCalendar::get() of each test, on Symfony's global clock, else NativeClock),
│                    #   UserTimeZoneSensitiveTrait + MockUserTimeZoneResolver (wrapped in by
│                    #   MockUserTimeZoneResolverPass when framework.test is on), DateAssertionsTrait, TimeServicesTrait
├── PHPStan/         # the rules of extension.neon (extra.phpstan, each off until its silarhiTime switch): ClocklessDateRule, ClocklessFunctionRule,
│                    #   ClockMidnightRule, TimeZoneNameRule, IntlDateFormatterTimeZoneRule; the bundle runs them on its own src/ (allRules)
│                    #   ExtensionTest runs PHPStan on the switches; the fixer and lint-staged use --path-mode=intersection
├── TwigCsFixer/     # node rules (lint only, so allowNonFixableRules()): PhpZoneFilterRule, ClocklessDateRule (reuses
│                    #   PHPStan\RelativeDate); TimeStandard holds them; tests lint the .twig next to each test
├── EasyAdmin/       # TimeZoneFieldConfigurator: the zone of each date field from its Doctrine type
├── Form/            # Extension/DateTimeTypeExtension (user zone), Type/AppDayType
├── Doctrine/        # Migration/TimeZoneShift (PostgreSQL, MySQL, MariaDB), Type/MutableDateTimeUtcType (the datetime
│                    #   of doctrine_utc_types, over DBAL's DateTimeUtcImmutableType: DBAL 4.6 deprecates its mutable types)
├── Exception/
└── TimeBundle.php   # configuration, services, the opt-in prepends (doctrine, serializer), PHP's zone at boot
docs/                # the documentation site (Starlight, @silarhi/docs-kit), deployed to GitHub Pages
tests/               # mirrors src/, Functional/ boots Fixtures/TestKernel (framework, twig, doctrine; null config:
                     #   without the bundle); Fixtures/PHPUnit/ holds a phpunit.xml that TimeZoneExtensionTest runs in
                     #   a nested PHPUnit process; TimeZoneSubscribersTest builds PHPUnit's events by reflection;
                     #   PHPStan/Data/ holds the code the rule tests analyse (out of PHPStan, Rector and the fixer)
```

## Documentation

The README is a landing page: the pitch, features, requirements, installation, a quick start and links. Everything
else is the site, [time-bundle.silarhi.dev](https://time-bundle.silarhi.dev), built from `docs/` (Starlight,
`@silarhi/docs-kit`): document a change there, never by growing the README.

## Rules

- Nothing that changes stored data is on by default: `set_php_timezone`, `doctrine_utc_types` and `serializer_utc` go
  together with a migration, in one release.
- A calendar value is midnight in PHP's zone, as `date_immutable` reads it, and is never converted.
- A zone that is set but wrong throws (`InvalidTimeZoneException`, through `TimeZones::create()`): only `null` falls
  back on the app zone.
- `model_timezone` is never set: PHP's zone is the zone the storage reads in, before and after the move to UTC.

## Build & Test Commands

```bash
composer install
vendor/bin/phpunit --no-coverage
# the lowest dependencies, on the lowest PHP (composer.lock is not committed)
PATH=/opt/homebrew/opt/php@8.2/bin:$PATH composer update --prefer-lowest
PATH=/opt/homebrew/opt/php@8.2/bin:$PATH vendor/bin/phpunit --no-coverage
vendor/bin/phpstan analyse
vendor/bin/php-cs-fixer fix
vendor/bin/rector process
```

## Releases

Lightweight tag `vX.Y.Z` on `origin/main` once CI is green, with a GitHub release whose notes follow the
`CHANGELOG.md` entry. Packagist updates from the GitHub hook.

## Changelog

`CHANGELOG.md`: entries go under the next version (`## [X.Y.Z] - Unreleased`, link
`[X.Y.Z]: …/compare/vA.B.C...vX.Y.Z`), never under `[Unreleased]`.
