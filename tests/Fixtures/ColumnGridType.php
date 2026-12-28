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

use StingerSoft\AggridBundle\Grid\AbstractGridType;
use StingerSoft\AggridBundle\Helper\GridBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

/**
 * A grid with a single column of a configurable type
 */
class ColumnGridType extends AbstractGridType
{
    public function buildGrid(GridBuilderInterface $builder, array $gridOptions): void
    {
        $builder->add('title', $gridOptions['column_type'], ['label' => 'Title'] + $gridOptions['column_options']);
    }

    public function getId(array $gridOptions): string
    {
        return 'column';
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefault('translation_domain', false);
        $resolver->setRequired(['column_type', 'column_options']);
    }
}
