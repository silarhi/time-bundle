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

The zone is asked when the form is built, so a [user time zone resolver](/guides/user-time-zone/) that reads the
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

With EasyAdmin installed (4.10+ or 5), the bundle sets the zone of every date field from the Doctrine type of its
property, before EasyAdmin formats it:

| Field                        | Doctrine type                    | Zone            | Form type                   |
| ---------------------------- | -------------------------------- | --------------- | --------------------------- |
| `DateTimeField`, `TimeField` | `datetime`, `datetime_immutable` | user            | unchanged                   |
| `DateField`, `TimeField`     | `date`, `time` (and immutable)   | the value's own | unchanged: a calendar value |
| `DateField`                  | `datetime`, `datetime_immutable` | app             | `AppDayType`, unless set    |

A field that sets its own zone (`->setTimezone()`) or form type keeps it. The dashboard only keeps the formats:

```php
public function configureCrud(): Crud
{
    return Crud::new()
        ->setDateFormat('dd/MM/y')
        ->setDateTimeFormat('dd/MM/y HH:mm');
}
```

EasyAdmin's zone only changes what a list or a detail page shows; the forms read theirs from the field types above.
