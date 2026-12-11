# Time Bundle

Time zones for Symfony apps, without a zone written in a template, a controller or a manager again. Every date is one
of four kinds:

| Kind     | Zone                          | For                                                                         |
| -------- | ----------------------------- | --------------------------------------------------------------------------- |
| System   | UTC                           | storage, logs, what a machine reads (API, webhooks, headers)                |
| App      | `app_timezone` (one per app)  | the rules: a day, a period, a deadline, a cron                              |
| User     | the app zone, or a provider's | what a person reads                                                         |
| Calendar | none                          | a day without time: a birth date, a validity, a `date` column. Never converted |

## Install

```bash
composer require silarhi/time-bundle
```

PHP 8.2+, Symfony 6.4, 7 or 8. `TimeZones`, `AppCalendar` and `DateFormatter` need nothing but `ext-intl` and
`psr/clock`; the bundle wires them with Twig, Form, Serializer and DoctrineBundle when they are installed.

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
    # locale: '%kernel.default_locale%'
    # formats: { seconds: 'dd/MM/y HH:mm:ss' }   # added to date, date_time, time and long
    # user_timezone_provider: App\Time\UserTimeZoneProvider
```

## In PHP

- `TimeZones`: `system()`, `app()`, `forUser()`. The only place that names a zone.
- `AppCalendar`: `today()` (the calendar value of the current day of the app), `dayOf($instant)`,
  `startOfDay($day)` and `endOfDay($day)` (the instants that day of the app starts and ends at, 23 or 25 hours apart on
  the days the clocks change).
- `DateFormatter`: `appDate()`, `appDateTime()`, `appTime()`, `userDate()`, `userDateTime()`, `userTime()`,
  `calendarDate()` and `isoDateTime()` (RFC 3339 in UTC). A format is a name of the configuration (`date`, `date_time`,
  `time`, `long`: "1er novembre 2026" in French) or an ICU pattern.
- `UserTimeZoneProviderInterface`: the zone of the person reading (a preference, the organization's); null falls back on
  the app zone.

"Now" comes from the clock (`ClockInterface`, `Clock::get()` where nothing is injected).

## In Twig

```twig
{{ invoice.dueAt|app_format_date }}            {# a date a rule of the app set #}
{{ document.createdAt|user_format_datetime }}  {# when something happened #}
{{ person.birthDate|calendar_format_date }}    {# a day without time #}
{{ news.publishedAt|iso_datetime }}            {# JSON-LD, <time datetime> #}
© {{ app_today()|calendar_format_date('y') }}
```

A filter takes a `DateTimeInterface`, a string PHP reads (`2026-12-11`, an ATOM date of a JSON column) or an int (a
Unix timestamp, as YAML gives a day); null gives an empty string.

## In forms

- Every `DateTimeType` shows and reads its value in the user zone (`view_timezone`); `model_timezone` stays PHP's zone.
- `AppDayType`: an instant typed as a day. "01/01/2027" is the instant that day starts in the app zone, shown back as
  the same day.
- `DateType` and `BirthdayType` are left alone: a calendar value is never converted.

## UTC storage, the day you move

Off by default: an app that stores wall times of its zone turns them on in one release, with the migration of its
data.

```yaml
silarhi_time:
    system_timezone: true     # PHP's zone is UTC when the kernel boots, whatever the php.ini
    doctrine_utc_types: true  # datetime and datetime_immutable are DBAL's UTC types
    serializer_utc: true      # the serializer writes RFC 3339 in UTC
```

```php
use Silarhi\TimeBundle\Doctrine\Migration\TimeZoneShift;

public function preUp(Schema $schema): void
{
    TimeZoneShift::assertSupported($this->connection, 'Europe/Paris');
}

public function up(Schema $schema): void
{
    $this->addSql(TimeZoneShift::sql($this->platform, 'user', ['created_at', 'updated_at'], 'Europe/Paris', 'UTC'));
}
```

`doctrine_utc_types` needs DBAL 4.5+, which has the UTC types. `TimeZoneShift` (DBAL 3.6+) writes PostgreSQL's `AT TIME ZONE` or MySQL's and MariaDB's `CONVERT_TZ`. MySQL and MariaDB only know a
zone name once their zone tables are loaded (`mysql_tzinfo_to_sql`): without them every date would become NULL, which
`assertSupported()` refuses. Leave out the columns already in UTC (dates parsed from a `…Z` string, the audit tables of
DH Auditor, `messenger_messages`) and the `date` columns.

The old containers write wall times until they stop: run that release in a maintenance window.

## License

MIT
