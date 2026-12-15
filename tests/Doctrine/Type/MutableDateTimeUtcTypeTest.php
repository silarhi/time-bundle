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

namespace Silarhi\TimeBundle\Tests\Doctrine\Type;

use function class_exists;

use DateTime;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Platforms\PostgreSQLPlatform;
use Doctrine\DBAL\Types\DateTimeUtcImmutableType;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\Deprecations\Deprecation;
use Override;
use PHPUnit\Framework\TestCase;
use Silarhi\TimeBundle\Doctrine\Type\MutableDateTimeUtcType;

final class MutableDateTimeUtcTypeTest extends TestCase
{
    #[Override]
    protected function setUp(): void
    {
        if (!class_exists(DateTimeUtcImmutableType::class)) {
            self::markTestSkipped('The UTC types of doctrine/dbal 4.5 or later');
        }
    }

    public function testADateTimeIsWrittenInUtcWhateverItsZone(): void
    {
        $date = new DateTime('2026-12-11 10:30:00', new DateTimeZone('Europe/Paris'));

        self::assertSame('2026-12-11 09:30:00', (new MutableDateTimeUtcType())->convertToDatabaseValue($date, new PostgreSQLPlatform()));
        // The object of the entity keeps its zone
        self::assertSame('Europe/Paris', $date->getTimezone()->getName());
    }

    public function testADateTimeIsReadInUtc(): void
    {
        $date = (new MutableDateTimeUtcType())->convertToPHPValue('2026-12-11 09:30:00', new PostgreSQLPlatform());

        self::assertInstanceOf(DateTime::class, $date);
        self::assertSame('2026-12-11T09:30:00+00:00', $date->format(\DATE_ATOM));
        self::assertSame('UTC', $date->getTimezone()->getName());
    }

    public function testNullAndADateTimeGoThroughAsTheyAre(): void
    {
        $type = new MutableDateTimeUtcType();
        $date = new DateTime('2026-12-11 09:30:00 UTC');

        self::assertNull($type->convertToDatabaseValue(null, new PostgreSQLPlatform()));
        self::assertNull($type->convertToPHPValue(null, new PostgreSQLPlatform()));
        self::assertSame($date, $type->convertToPHPValue($date, new PostgreSQLPlatform()));
    }

    public function testTheColumnIsTheOneOfTheImmutableType(): void
    {
        self::assertSame(
            (new DateTimeUtcImmutableType())->getSQLDeclaration([], new PostgreSQLPlatform()),
            (new MutableDateTimeUtcType())->getSQLDeclaration([], new PostgreSQLPlatform()),
        );
    }

    public function testAnImmutableDateIsRefused(): void
    {
        $this->expectException(InvalidType::class);

        (new MutableDateTimeUtcType())->convertToDatabaseValue(new DateTimeImmutable('2026-12-11 09:30:00 UTC'), new PostgreSQLPlatform());
    }

    public function testItTriggersNoDeprecationOfDbal(): void
    {
        Deprecation::enableTrackingDeprecations();
        $before = Deprecation::getTriggeredDeprecations();
        $type = new MutableDateTimeUtcType();
        $type->getSQLDeclaration([], new PostgreSQLPlatform());
        $type->convertToPHPValue($type->convertToDatabaseValue(new DateTime('2026-12-11 09:30:00 UTC'), new PostgreSQLPlatform()), new PostgreSQLPlatform());

        self::assertSame($before, Deprecation::getTriggeredDeprecations());
    }
}
