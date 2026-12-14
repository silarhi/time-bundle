---
title: Testing
description: Read the time zones of a Symfony app in its tests, run them in another zone, pin the zone of a test, mock the zone of the users and assert instants and calendar dates.
sidebar:
    order: 7
---

## Read the configuration of the app

Register the extension in `phpunit.xml`:

```xml
<!-- phpunit.xml.dist -->
<extensions>
    <bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension"/>
</extensions>
```

When the run starts, it boots the kernel of the app once, the `KERNEL_CLASS` that `KernelTestCase` reads (in
`APP_ENV`, else `test`), and reads its `silarhi_time` configuration: neither `phpunit.xml` nor the tests repeat it.

- Each test has `AppCalendar::get()` in the app zone from its `setUp()` on, the calendar of the code that gets no
  service (an entity, an enum), on Symfony's global clock: `ClockSensitiveTrait::mockTime()` moves its days too
  (without symfony/clock, the system clock). A kernel booted in the test replaces it, and gives it back when it shuts
  down.
- With [`set_php_timezone`](/guides/utc-storage/), the run is in the system zone, as the kernel sets it when it
  boots: a test without a kernel, and a data provider, run in the zone of the app's code. A kernel booted in a test
  gives PHP's zone back when it shuts down.
- [`TimeServicesTrait`](#build-the-services-by-hand) builds the services of that configuration.

An app without a kernel, or without the bundle, gives its app zone instead; given with a kernel, it wins over the
configuration:

```xml
<bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension">
    <parameter name="app_timezone" value="Europe/Paris"/>
</bootstrap>
```

## Run the suite in a zone far from UTC

Code that leans on the `php.ini` of the machine passes on a CI in UTC and breaks in production. The `timezone`
parameter runs the suite in another zone, whatever the configuration says, such as one 14 hours away, where such code
fails at once:

```xml
<bootstrap class="Silarhi\TimeBundle\PHPUnit\TimeZoneExtension">
    <parameter name="timezone" value="Pacific/Kiritimati"/>
</bootstrap>
```

The tests then run in that zone too: `new DateTimeImmutable('today')` in a test is the day in Kiritimati, not the day
of the app, so a test that means a day of the app takes `AppCalendar::get()->today()`. The
[PHPStan rules](/guides/consistency/) already find the code of `src/` that reads PHP's zone: the parameter is a net
for what they cannot see, at the cost of those changes in the tests. With `set_php_timezone`, a kernel that boots
sets PHP's zone to the system zone whatever the run says, until it shuts down: the parameter then tests the code that
runs before the kernel.

## Pin the zone of a test

`#[WithTimeZone]` sets PHP's zone while a test runs, and restores it after. On the class, it applies to each of its
tests; on a method, it wins over the class.

```php
use Silarhi\TimeBundle\PHPUnit\WithTimeZone;

#[WithTimeZone('Europe/Paris')]
final class InvoiceDueDateTest extends TestCase
{
    public function testTheDueDateInParis(): void
    {
        // ...
    }

    #[WithTimeZone('America/New_York')]
    public function testTheSameDueDateInNewYork(): void
    {
        // ...
    }
}
```

It needs the `TimeZoneExtension` in `phpunit.xml`. Data providers run before it, in the zone of the run. A zone PHP
does not know fails the test.

## Mock the zone of the users

In a `KernelTestCase` or a `WebTestCase`, `mockUserTimeZone()` makes every user read in a zone until the end of the
test, as `ClockSensitiveTrait` does for the clock:

```php
use Silarhi\TimeBundle\PHPUnit\UserTimeZoneSensitiveTrait;

final class InvoiceControllerTest extends WebTestCase
{
    use UserTimeZoneSensitiveTrait;

    public function testTheDatesOfAnInvoiceInTokyo(): void
    {
        $client = self::createClient();
        self::mockUserTimeZone('Asia/Tokyo');

        $client->request('GET', '/invoices/1');

        self::assertSelectorTextContains('.paid-at', '12/12/2026 18:30');
    }
}
```

`null` mocks a user without a zone of their own: the app zone. In the test environment (`framework.test: true`), the
bundle wraps your resolver in a `MockUserTimeZoneResolver`, which answers for every user once mocked; a kernel booted
again starts without it.

## Build the services by hand

A unit test that builds a service itself, with a `MockClock`, takes the services of the bundle from
`TimeServicesTrait` instead of wiring `TimeZones` and a resolver:

```php
use Silarhi\TimeBundle\PHPUnit\TimeServicesTrait;
use Symfony\Component\Clock\MockClock;

final class OfferPublisherTest extends TestCase
{
    use TimeServicesTrait;

    public function testAnOfferEndsAtTheEndOfItsDay(): void
    {
        $publisher = new OfferPublisher(self::createAppCalendar(clock: new MockClock('2026-12-11 23:30 UTC')));
        // ...
    }
}
```

What `createTimeZones()`, `createAppCalendar()` and `createDateFormatter()` are not given comes from the configuration
the extension read: the app and system zones, the locale and the formats. Give a value to test another one:
`createTimeZones(userTimeZone: 'Asia/Tokyo')` makes every user read in Tokyo, `createAppCalendar('America/New_York')`
counts the days of New York. `createAppCalendar()` reads Symfony's global clock unless given one. Without the
extension, give the app zone (and the locale of `createDateFormatter()`); the system zone is then UTC, and the formats
the defaults. In a `KernelTestCase`, take the services from the container instead: they follow the configuration.

## Assert dates

```php
use Silarhi\TimeBundle\PHPUnit\DateAssertionsTrait;

final class TrialTest extends TestCase
{
    use DateAssertionsTrait;

    public function testTheTrialEnds(): void
    {
        // The same moment, whatever the zones: compared, and shown on failure, in UTC
        self::assertSameInstant('2027-01-15 00:00 Europe/Paris', $account->getTrialEndsAt());

        // A day without time: midnight of that day in its own zone, never converted
        self::assertCalendarDate('2027-01-15', $offer->getEndDate());
    }
}
```
