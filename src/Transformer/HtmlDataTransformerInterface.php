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

namespace StingerSoft\AggridBundle\Transformer;

/**
 * Marks data transformers whose result is HTML. They are responsible for escaping the values they put into it, transformers
 * running after them must not escape the result again.
 */
interface HtmlDataTransformerInterface extends DataTransformerInterface {}
