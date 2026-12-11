---
title: Forms
description: Date-time fields in the user zone, AppDayType for an instant typed as a day, and calendar values left alone.
sidebar:
    order: 3
---

## Date-time fields

Every `DateTimeType` shows and reads its value in the user zone: the bundle sets its `view_timezone`. Its
`model_timezone` stays unset, PHP's zone, the zone the storage reads in. A field that sets `view_timezone` itself
keeps it.

```php
$builder->add('startsAt', DateTimeType::class, [
    'widget' => 'single_text',
    'input' => 'datetime_immutable',
]);
// "2026-12-11T10:30" typed in Paris is 2026-12-11 09:30 UTC
```

The zone is asked when the form is built, so a [user time zone provider](/guides/user-time-zone/) that reads the
current user works in a worker (FrankenPHP, RoadRunner) too.

## An instant typed as a day

A deadline or the start of a validity is often typed as a day, but stored as an instant. `AppDayType` makes
"01/01/2027" the instant that day starts in the app zone, and shows it back as the same day:

```php
use Silarhi\TimeBundle\Form\Type\AppDayType;

$builder->add('sunsetAt', AppDayType::class, [
    'required' => false,
]);
```

It is a `DateType` with `widget: single_text`, `input: datetime_immutable` and the app zone as `view_timezone`: any
`DateType` option works.

## Calendar values

`DateType` and `BirthdayType` are left alone: a calendar value, a `date` column, is never converted. Keep them for a
birth date or the days of an offer.

## EasyAdmin

EasyAdmin reads its zone and formats from the dashboard, which every CRUD controller starts from:

```php
use Silarhi\TimeBundle\Zone\TimeZones;

public function __construct(private readonly TimeZones $timeZones)
{
}

public function configureCrud(): Crud
{
    return Crud::new()
        ->setTimezone($this->timeZones->forUser()->getName())
        ->setDateFormat('dd/MM/y')
        ->setDateTimeFormat('dd/MM/y HH:mm');
}
```

An instant typed as a day takes `AppDayType` and shows in the app zone:

```php
yield DateField::new('sunsetAt')
    ->setFormType(AppDayType::class)
    ->setTimezone($this->timeZones->app()->getName());
```
