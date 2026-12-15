# Changelog

## [0.4.1] - Unreleased

### Fixed

- `doctrine_utc_types` no longer triggers DBAL 4.6's deprecation of its mutable `DateTimeUtcType`, which every app with
  the switch hit, if only through `executed_at` of `doctrine_migration_versions`: `datetime` is `MutableDateTimeUtcType`,
  a `DateTime` written in UTC through `DateTimeUtcImmutableType`, as DBAL advises

## [0.4.0] - 2026-12-15

### Changed

- `DateFormatter` writes the dates in the locale of the request: a `kernel.locale_aware` service, it follows `_locale`,
  the `LocaleSwitcher` and `TemplatedEmail::locale()`, else `framework.default_locale`, for a command or a message
- The default formats follow the locale: `date`, `date_time`, `time` and `long` are ICU skeletons
  (`DateFormatter::DEFAULT_SKELETONS`, in place of `DEFAULT_PATTERNS`), the same dates in French, `12/11/2026` and
  `December 11, 2026` in English; a pattern of `formats` is written as it is in every locale
- Requires `symfony/translation-contracts` (`^2.5 || ^3.0`)

### Added

- A format of `formats` is an ICU pattern, a skeleton (`{ skeleton: 'ddMMyjjmmss' }`), written in the order of each
  locale, or ICU patterns by locale (`{ fr: "dd/MM/y 'à' HH:mm", en: "MM/dd/y 'at' h:mm a" }`), taken for the locale,
  else its language, else the skeleton of the format; a locale that has none throws an `InvalidFormatException`

### Fixed

- `TimeZoneExtension` gives the run its exception handler back after it boots the kernel of the app, which
  FrameworkBundle 6.4 replaces

### Removed

- The `locale` option and the `silarhi_time.locale` parameter: the request and `framework.default_locale` set the
  locale, as they do for the translator

## [0.3.0] - 2026-12-15

### Changed

- `system_timezone` is the system zone, `TimeZones::system()`, `UTC` by default, no longer a switch: the switch that
  sets PHP's zone to it when the kernel boots is `set_php_timezone`, and a boolean `system_timezone` fails with a
  message that names it. `TimeZones::SYSTEM` is gone; `TimeZones` takes the system zone after the resolver.
  `doctrine_utc_types` needs `system_timezone: UTC`
- `TimeZoneExtension` reads the `silarhi_time` configuration of the app from its kernel (`KERNEL_CLASS`) when the run
  starts: each test has `AppCalendar::get()` in the app zone without the `app_timezone` parameter, which now replaces
  the zone of the configuration, and with `set_php_timezone` the run is in the system zone
- A kernel that set PHP's zone (`set_php_timezone`) gives the previous one back when it shuts down: a test keeps the
  zone of the run after a kernel test

### Added

- `TimeServicesTrait` builds the services of that configuration: the app zone, the locale and the formats are
  optional (`createAppCalendar(clock: $clock)`, `createDateFormatter()`), `createTimeZones()` takes the system zone,
  and `createAppCalendar()` reads Symfony's global clock unless given one; `TimeConfiguration` holds the configuration
  of the run
- The `system_timezone` parameter of `TimeZoneExtension`, next to `app_timezone`: the zones of a run with PHPUnit
  alone, which replace those of the configuration in a Symfony app
- The parameters `silarhi_time.set_php_timezone`, `silarhi_time.locale` and `silarhi_time.formats`

## [0.2.0] - 2026-12-14

### Added

- twig-cs-fixer (3.6+): `TimeStandard`, or its rules one by one, refuses in the templates the date filters of Twig and
  twig/intl-extra, which format in Twig's zone (`PhpZoneFilterRule`), and a date read from the system clock, `date()`
  or a date string relative to now given to a date filter (`ClocklessDateRule`)

## [0.1.1] - 2026-12-14

### Fixed

- The bundle boots without symfony/clock: `AppCalendar` reads the `clock` service of the app when it has one, else
  the system clock (`NativeClock`); so does the `app_timezone` of `TimeZoneExtension`, which threw before
- `silarhiTime.clock` leaves a clock alone: a class that implements `ClockInterface` reads the system clock

## [0.1.0] - 2026-12-14

### Added

- `TimeZones` (system, app and user zones), `AppCalendar` and `DateFormatter`; `AppCalendar::get()`, the calendar of
  the kernel where nothing is injected (an entity, an enum), as `Clock::get()`
- The zone of each user: `UserTimeZoneAwareInterface` on the user entity, read by `UserTimeZoneResolver` from the
  security token; `UserTimeZoneResolverInterface` (`resolve()`, `resolveForUser()`) for a resolver of your own; the
  reader of the request (`TimeZones::user()`, `DateFormatter::user*()`) or a given user, such as an email's recipient
  (`forUser()`, `user*For()`, `user:` of the `user_*` filters)
- A zone PHP does not know fails loudly: `InvalidTimeZoneException`, from the app zone, a user's zone or a migration;
  a `user_timezone_resolver` that does not exist or is not a resolver stops the container from building
- EasyAdmin: `TimeZoneFieldConfigurator` sets the zone of every date field from the Doctrine type of its property
- PHPUnit: `TimeZoneExtension` (PHP's zone for a run, and with `app_timezone` the `AppCalendar::get()` of each test) and
  `#[WithTimeZone]` (for a test), `UserTimeZoneSensitiveTrait`
  (`mockUserTimeZone()` in kernel tests), `DateAssertionsTrait` (`assertSameInstant()`, `assertCalendarDate()`),
  `TimeServicesTrait` (the services built by hand, from a clock of the test)
- PHPStan: `extension.neon`, registered by phpstan/extension-installer, its rules off until `silarhiTime.allRules` (or
  `clock`, `midnight`, `zoneName`, `intlZone`): they refuse a date read from the system clock, a relative date held in a
  constant included (`silarhiTime.clock`), midnight of now in PHP's zone (`silarhiTime.midnight`), a zone named in the
  code (`silarhiTime.zoneName`) and an `IntlDateFormatter` without a zone (`silarhiTime.intlZone`)
- Twig: `app_format_*`, `user_format_*`, `calendar_format_date`, `iso_date`, `iso_datetime` and `app_today()`;
  `DateFormatter::isoDate()`, a calendar value for a machine (`2026-12-11`), never converted
- Forms: the user zone of every `DateTimeType`, `AppDayType`
- Opt-in UTC storage: `system_timezone`, `doctrine_utc_types` and `serializer_utc`
- `TimeZoneShift`: the SQL of the migration of the stored dates, PostgreSQL, MySQL and MariaDB

[0.4.1]: https://github.com/silarhi/time-bundle/compare/v0.4.0...v0.4.1
[0.4.0]: https://github.com/silarhi/time-bundle/compare/v0.3.0...v0.4.0
[0.3.0]: https://github.com/silarhi/time-bundle/compare/v0.2.0...v0.3.0
[0.2.0]: https://github.com/silarhi/time-bundle/compare/v0.1.1...v0.2.0
[0.1.1]: https://github.com/silarhi/time-bundle/compare/v0.1.0...v0.1.1
[0.1.0]: https://github.com/silarhi/time-bundle/releases/tag/v0.1.0
