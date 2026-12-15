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

namespace Silarhi\TimeBundle\Doctrine\Type;

use DateTime;
use DateTimeImmutable;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\DateTimeUtcImmutableType;
use Doctrine\DBAL\Types\Exception\InvalidType;
use Doctrine\DBAL\Types\PhpDateTimeMappingType;
use Doctrine\DBAL\Types\Type;
use Override;

/**
 * The datetime type of doctrine_utc_types: a DateTime written in UTC whatever its zone, read in UTC. DBAL 4.6
 * deprecates its DateTimeUtcType, as every mutable type, and advises a type of the app over the immutable one: this one.
 */
final class MutableDateTimeUtcType extends Type implements PhpDateTimeMappingType
{
    private readonly DateTimeUtcImmutableType $immutableType;

    public function __construct()
    {
        $this->immutableType = new DateTimeUtcImmutableType();
    }

    #[Override]
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $this->immutableType->getSQLDeclaration($column, $platform);
    }

    #[Override]
    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        if (null === $value) {
            return null;
        }

        if (!$value instanceof DateTime) {
            throw InvalidType::new($value, self::class, ['null', DateTime::class]);
        }

        return $this->immutableType->convertToDatabaseValue(DateTimeImmutable::createFromMutable($value), $platform);
    }

    #[Override]
    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?DateTime
    {
        if (null === $value || $value instanceof DateTime) {
            return $value;
        }

        return DateTime::createFromImmutable($this->immutableType->convertToPHPValue($value, $platform));
    }
}
