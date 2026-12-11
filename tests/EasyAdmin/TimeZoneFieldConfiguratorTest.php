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

namespace Silarhi\TimeBundle\Tests\EasyAdmin;

use DateTimeImmutable;
use DateTimeZone;
use EasyCorp\Bundle\EasyAdminBundle\Context\AdminContext;
use EasyCorp\Bundle\EasyAdminBundle\Dto\EntityDto;
use EasyCorp\Bundle\EasyAdminBundle\Dto\FieldDto;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateField;
use EasyCorp\Bundle\EasyAdminBundle\Field\DateTimeField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TextField;
use EasyCorp\Bundle\EasyAdminBundle\Field\TimeField;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;
use ReflectionClass;
use Silarhi\TimeBundle\EasyAdmin\TimeZoneFieldConfigurator;
use Silarhi\TimeBundle\Form\Type\AppDayType;
use Silarhi\TimeBundle\Tests\Fixtures\NewYorkTimeZoneResolver;
use Silarhi\TimeBundle\Zone\TimeZones;
use Silarhi\TimeBundle\Zone\UserTimeZoneResolver;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\Form\Extension\Core\Type\DateType;

// Without the bundle dependencies, EasyAdmin is not installed
#[Group('easyadmin')]
final class TimeZoneFieldConfiguratorTest extends TestCase
{
    /**
     * @param class-string $fieldFqcn
     */
    #[DataProvider('fields')]
    public function testTheZoneOfAField(string $fieldFqcn, string $doctrineType, ?string $formType, string $zone, ?string $expectedFormType): void
    {
        $field = $this->field($fieldFqcn, $doctrineType, new DateTimeImmutable('2026-12-11', new DateTimeZone('Pacific/Kiritimati')), $formType);

        $this->configure($field);

        self::assertSame($zone, $field->getCustomOption(DateTimeField::OPTION_TIMEZONE));
        self::assertSame($expectedFormType, $field->getFormType());
    }

    /** @return iterable<string, array{class-string, string, string|null, string, string|null}> */
    public static function fields(): iterable
    {
        yield 'an instant: the user zone' => [DateTimeField::class, 'datetime_immutable', DateTimeType::class, 'America/New_York', DateTimeType::class];
        yield 'a time of an instant: the user zone' => [TimeField::class, 'datetime', null, 'America/New_York', null];
        yield 'a day: its own zone' => [DateField::class, 'date_immutable', DateType::class, 'Pacific/Kiritimati', DateType::class];
        yield 'a time of day: its own zone' => [TimeField::class, 'time_immutable', null, 'Pacific/Kiritimati', null];
        yield 'an instant typed as a day: the app zone' => [DateField::class, 'datetime_immutable', DateType::class, 'Europe/Paris', AppDayType::class];
        yield 'an instant typed as a day, a form type of its own' => [DateField::class, 'datetime', 'App\\Form\\WeekType', 'Europe/Paris', 'App\\Form\\WeekType'];
    }

    public function testAZoneSetOnTheFieldWins(): void
    {
        $field = $this->field(DateField::class, 'datetime_immutable', null, DateType::class);
        $field->setCustomOption(DateTimeField::OPTION_TIMEZONE, 'Asia/Tokyo');

        $this->configure($field);

        self::assertSame('Asia/Tokyo', $field->getCustomOption(DateTimeField::OPTION_TIMEZONE));
        self::assertSame(DateType::class, $field->getFormType());
    }

    public function testAnEmptyDayIsLeftToTheDashboard(): void
    {
        $field = $this->field(DateField::class, 'date_immutable', null, DateType::class);

        $this->configure($field);

        self::assertNull($field->getCustomOption(DateTimeField::OPTION_TIMEZONE));
    }

    public function testOnlyTheDateFields(): void
    {
        $configurator = new TimeZoneFieldConfigurator(new TimeZones('Europe/Paris', new UserTimeZoneResolver(null)));
        $entity = (new ReflectionClass(EntityDto::class))->newInstanceWithoutConstructor();

        self::assertTrue($configurator->supports($this->field(DateTimeField::class, 'datetime', null, null), $entity));
        self::assertFalse($configurator->supports($this->field(TextField::class, 'string', null, null), $entity));
    }

    /**
     * @param class-string $fieldFqcn
     */
    private function field(string $fieldFqcn, string $doctrineType, ?DateTimeImmutable $value, ?string $formType): FieldDto
    {
        $field = new FieldDto();
        $field->setFieldFqcn($fieldFqcn);
        $field->setDoctrineMetadata(['type' => $doctrineType]);
        $field->setValue($value);
        if (null !== $formType) {
            $field->setFormType($formType);
        }

        return $field;
    }

    private function configure(FieldDto $field): void
    {
        // Neither the entity nor the context is read
        $entity = (new ReflectionClass(EntityDto::class))->newInstanceWithoutConstructor();
        $context = (new ReflectionClass(AdminContext::class))->newInstanceWithoutConstructor();

        (new TimeZoneFieldConfigurator(new TimeZones('Europe/Paris', new NewYorkTimeZoneResolver())))->configure($field, $entity, $context);
    }
}
