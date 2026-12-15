---
title: Moving to UTC storage
description: Store every instant in UTC with the Time Bundle, and migrate the dates an app stored in its own zone with TimeZoneShift.
sidebar:
    order: 5
---

Doctrine's `datetime_immutable` writes the wall time of an object without its zone: an app whose PHP runs in
Europe/Paris stores Paris times, one whose CI runs in UTC stores UTC times, and a date parsed from a `…Z` string is
stored in UTC next to them. The Time Bundle can store every instant in UTC, whatever the zone of the object and the
`php.ini`. It is off by default, because the dates already stored move with it.

## The switches

```yaml
# config/packages/silarhi_time.yaml
silarhi_time:
    app_timezone: Europe/Paris
    set_php_timezone: true # PHP's zone is the system zone, UTC, when the kernel boots, whatever the php.ini
    doctrine_utc_types: true # datetime_immutable and datetime are written in UTC (DBAL 4.5+)
    serializer_utc: true # the serializer writes RFC 3339 in UTC
```

- `doctrine_utc_types` overrides the two types: the entities keep `Types::DATETIME_IMMUTABLE`, and the tables of
  other bundles (OAuth tokens, reset password requests) follow. `datetime_immutable` is DBAL's
  `DateTimeUtcImmutableType`; `datetime` is the bundle's `MutableDateTimeUtcType`, which writes a `DateTime` through
  it, since DBAL 4.6 deprecates its mutable types. The schema does not change:
  `doctrine:migrations:diff` gives nothing.
- `set_php_timezone` makes a calendar value midnight UTC, and `new DateTimeImmutable('today')` the day in UTC: move
  "today" to [`AppCalendar::today()`](/getting-started/kinds-of-dates/#the-day-of-the-app) first.
- `serializer_utc` changes the dates an API writes from `+01:00` to `Z`: the same instants, written differently.
  A field with its own `#[Context]` keeps it.

## The migration

The three switches and the migration of the stored dates only work together: any one without the others reads every
stored date one or two hours off. Ship them in one release.

```php
use Silarhi\TimeBundle\Doctrine\Migration\TimeZoneShift;

final class Version20270115000000 extends AbstractMigration
{
    private const COLUMNS = [
        'user' => ['created_at', 'updated_at'],
        'invoice' => ['created_at', 'paid_at'],
    ];

    public function preUp(Schema $schema): void
    {
        TimeZoneShift::assertSupported($this->connection, 'Europe/Paris');
    }

    public function up(Schema $schema): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $this->addSql(TimeZoneShift::sql($this->platform, $table, $columns, 'Europe/Paris', 'UTC'));
        }
    }

    public function down(Schema $schema): void
    {
        foreach (self::COLUMNS as $table => $columns) {
            $this->addSql(TimeZoneShift::sql($this->platform, $table, $columns, 'UTC', 'Europe/Paris'));
        }
    }
}
```

`TimeZoneShift::sql()` writes PostgreSQL's `AT TIME ZONE`, MySQL's and MariaDB's `CONVERT_TZ`. The hour that exists
twice at the end of the summer is read as winter time: the rows of its first hour end one hour late.

:::caution[MySQL and MariaDB]
They only know a zone name once their zone tables are loaded (`mysql_tzinfo_to_sql /usr/share/zoneinfo | mysql -u root
mysql`). Without them, `CONVERT_TZ` gives `NULL` and the migration would empty the columns: `assertSupported()` refuses
the server instead. Call it in `preUp()` and `preDown()`.
:::

## Which columns move

Every `datetime` column the app wrote with its clock, but:

- the dates parsed from a string that carries its offset (an API's `…Z`): already UTC;
- the tables of a bundle that writes UTC itself: `messenger_messages`, the audit tables of DH Auditor;
- the `date` columns: calendar values, never converted.

List the columns from the mappings, and check one recent row of each kind against the clock before writing the
migration.

## The release

The old containers write wall times of the old zone until they stop: the migration cannot run while they serve.

1. Dump the database.
2. Stop the web containers and the workers.
3. Run the migrations with the new release.
4. Start the new containers.
5. Check a date shown before the release against the same one after.

Roll back: stop, restore the dump, start the previous release.
