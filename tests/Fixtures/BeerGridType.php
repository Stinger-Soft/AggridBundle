<?php

declare(strict_types=1);

/*
 * This file is part of the Stinger Soft AgGrid package.
 *
 * (c) Oliver Kotte <oliver.kotte@stinger-soft.net>
 * (c) Florian Meyer <florian.meyer@stinger-soft.net>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace StingerSoft\AggridBundle\Tests\Fixtures;

use StingerSoft\AggridBundle\Column\DateTimeColumnType;
use StingerSoft\AggridBundle\Column\IntegerColumnType;
use StingerSoft\AggridBundle\Column\NumberFormatterColumnType;
use StingerSoft\AggridBundle\Column\StringColumnType;
use StingerSoft\AggridBundle\Column\YesNoColumnType;
use StingerSoft\AggridBundle\Grid\AbstractGridType;
use StingerSoft\AggridBundle\Helper\GridBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class BeerGridType extends AbstractGridType
{
    public function buildGrid(GridBuilderInterface $builder, array $gridOptions): void
    {
        $builder->add('id', IntegerColumnType::class, ['label' => 'ID']);
        $builder->add('title', StringColumnType::class, ['label' => 'Title']);
        $builder->add('strength', NumberFormatterColumnType::class, ['label' => 'Strength', 'number_formatter_pattern' => '0.0']);
        $builder->add('brewedAt', DateTimeColumnType::class, ['label' => 'Brewed at']);
        $builder->add('available', YesNoColumnType::class, ['label' => 'Available']);
    }

    public function getId(array $gridOptions): string
    {
        return 'beers';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('translation_domain', false);
    }
}
