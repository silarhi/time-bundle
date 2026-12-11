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

namespace Silarhi\TimeBundle\Form\Extension;

use Override;
use Silarhi\TimeBundle\Zone\TimeZones;
use Symfony\Component\Form\AbstractTypeExtension;
use Symfony\Component\Form\Extension\Core\Type\DateTimeType;
use Symfony\Component\OptionsResolver\Options;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A date-time field shows and reads its value in the user zone. model_timezone stays unset, PHP's zone: the zone the
 * storage reads in. The zone is asked when the form is built, never kept: the extension outlives a request in a worker.
 */
final class DateTimeTypeExtension extends AbstractTypeExtension
{
    public function __construct(
        private readonly TimeZones $timeZones,
    ) {
    }

    #[Override]
    public static function getExtendedTypes(): iterable
    {
        yield DateTimeType::class;
    }

    #[Override]
    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('view_timezone', fn (Options $options): string => $this->timeZones->forUser()->getName());
    }
}
