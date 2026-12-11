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

namespace Silarhi\TimeBundle\Form\Type;

use DateTimeImmutable;
use Override;
use Silarhi\TimeBundle\Zone\TimeZones;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\DateType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * An instant typed as a day (a deadline, the start of a validity): "01/01/2027" is the instant that day starts in the
 * app zone, shown back as the same day. A day without time (a calendar value) is a plain DateType, never converted.
 *
 * @extends AbstractType<DateTimeImmutable>
 */
final class AppDayType extends AbstractType
{
    public function __construct(
        private readonly TimeZones $timeZones,
    ) {
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'widget' => 'single_text',
            'input' => 'datetime_immutable',
            'view_timezone' => fn (Options $options): string => $this->timeZones->app()->getName(),
        ]);
    }

    #[Override]
    public function getParent(): string
    {
        return DateType::class;
    }
}
