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

use StingerSoft\AggridBundle\Column\ColumnInterface;
use StingerSoft\AggridBundle\Column\ColumnTrait;
use Twig\Environment;
use Twig\Error\LoaderError;
use Twig\Error\RuntimeError;
use Twig\Error\SyntaxError;

use function Symfony\Component\String\u;

class AbridgedStringDataTransformer implements HtmlDataTransformerInterface
{
    use ColumnTrait;

    /**
     * @var Environment the twig environment used for rendering views
     */
    protected $environment;

    /**
     * LinkDataTransformer constructor.
     *
     * @param Environment $environment the twig environment used for rendering views
     */
    public function __construct(Environment $environment)
    {
        $this->environment = $environment;
    }

    /**
     * @inheritDoc
     * @throws LoaderError
     * @throws RuntimeError
     * @throws SyntaxError
     */
    public function transform(ColumnInterface $column, $item, $value)
    {
        $options = $column->getColumnOptions();
        $path = $column->getPath();

        if (is_array($value)) {
            $value = implode(', ', $value);
        }
        if ($value === null && isset($options['nl2space'])) {
            $value = '';
        }

        $max = $this->getDelegateValueOrScalar('max', $item, $path, $options);
        $wrap = $this->getDelegateValueOrScalar('wrap', $item, $path, $options);
        $tooltipMax = $this->getDelegateValueOrScalar('tooltipMax', $item, $path, $options);
        $tooltipWrap = $this->getDelegateValueOrScalar('tooltip_wrap', $item, $path, $options);

        $value = (string) $value;
        //If newline should be replaced by spaces, abridge
        $text = isset($options['nl2space']) ? trim(preg_replace('/(\r\n|\r|\n|\t|\s+)+/', ' ', $value)) : $value;
        $tooltip = $abridged = null;
        // -1 is the default of all of these options: no limit, or the same as "max"
        if ($max != -1 && $value !== '' && mb_strlen($value) > $max) {
            $wrap = $wrap === -1 ? $max : $wrap;
            $tooltipMax = $tooltipMax === -1 ? $max : $tooltipMax;
            $tooltipWrap = $tooltipWrap === -1 ? $max : $tooltipWrap;

            $text = $wrap ? u($text)->wordwrap((int) $wrap)->toString() : $text;
            $abridged = u($text)->truncate((int) $max)->toString();
            $tooltip = $tooltipMax > 0 ? u($value)->truncate((int) $tooltipMax)->toString() : $value;
            $tooltip = $tooltipWrap ? u($value)->wordwrap((int) $tooltipWrap)->toString() : $tooltip;
        }

        return $this->environment->render('@StingerSoftAggrid/Column/abridged_string.html.twig', [
            'item'       => $item,
            'path'       => $path,
            'value'      => $value,
            'text'       => $text,
            'abridged'   => $abridged,
            'tooltip'    => $tooltip,
            'container'  => $this->getDelegateValueOrScalar('container', $item, $path, $options),
            'fullscreen' => $this->getDelegateValueOrScalar('fullscreen', $item, $path, $options),
            'nl2br'      => $options['nl2br'],
            'html'       => $options['html_value'],
        ]);
    }
}
