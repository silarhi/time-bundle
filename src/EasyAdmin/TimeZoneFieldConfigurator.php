<?php

declare(strict_types=1);

/*
 * This file is part of the Time Bundle package.
 *
 * (c) SILARHI <dev@silarhi.fr>
 *
 * This source file is subject to the MIT license that is bundled
 * with this source code in the file LICENSE.
 */

namespace Silarhi\TimeBundle\EasyAdmin;

use DateTimeInterface;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Contracts\Field\FieldConfiguratorInterface;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TimeField;

use function in_array;

use Override;
use Silarhi\TimeBundle\Form\Type\AppDayType;
use Silarhi\TimeBundle\Zone\TimeZones;
use Symfony\Component\Form\Extension\Core\Type\DateType;

/**
 * The zone of the date fields of EasyAdmin, from the Doctrine type of their property: an instant in the user zone, a
 * day or a time without zone (date, time columns) in its own zone, never converted, and an instant shown as a day
 * (a DateField on a datetime column) in the app zone, typed with AppDayType. A field that sets its own timezone or
 * form type keeps it. Runs after EasyAdmin reads the Doctrine mapping, before it formats the value.
 */
final readonly class TimeZoneFieldConfigurator implements FieldConfiguratorInterface
{
    public const PRIORITY = 100;

    private const CALENDAR_TYPES = ['date', 'date_immutable', 'time', 'time_immutable'];

    public function __construct(
        private TimeZones $timeZones,
    ) {
    }

    #[Override]
    public function supports(FieldDto $field, EntityDto $entityDto): bool
    {
        return in_array($field->getFieldFqcn(), [DateTimeField::class, DateField::class, TimeField::class], true);
    }

    #[Override]
    public function configure(FieldDto $field, EntityDto $entityDto, AdminContext $context): void
    {
        if (null !== $field->getCustomOption(DateTimeField::OPTION_TIMEZONE)) {
            return;
        }

        $value = $field->getValue();
        if (in_array($field->getDoctrineMetadata()->get('type'), self::CALENDAR_TYPES, true)) {
            if ($value instanceof DateTimeInterface) {
                $field->setCustomOption(DateTimeField::OPTION_TIMEZONE, $value->getTimezone()->getName());
            }

            return;
        }

        if (DateField::class !== $field->getFieldFqcn()) {
            $field->setCustomOption(DateTimeField::OPTION_TIMEZONE, $this->timeZones->forUser()->getName());

            return;
        }

        $field->setCustomOption(DateTimeField::OPTION_TIMEZONE, $this->timeZones->app()->getName());
        if (in_array($field->getFormType(), [null, DateType::class], true)) {
            $field->setFormType(AppDayType::class);
        }
    }
}
