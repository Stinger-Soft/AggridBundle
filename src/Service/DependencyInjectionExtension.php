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

namespace StingerSoft\AggridBundle\Service;

use Psr\Container\ContainerInterface;
use ReflectionException;
use StingerSoft\AggridBundle\Column\ColumnTypeExtensionInterface;
use StingerSoft\AggridBundle\Column\ColumnTypeInterface;
use StingerSoft\AggridBundle\Components\ComponentTypeInterface;
use StingerSoft\AggridBundle\Exception\InvalidArgumentTypeException;
use StingerSoft\AggridBundle\Filter\FilterTypeExtensionInterface;
use StingerSoft\AggridBundle\Filter\FilterTypeInterface;
use StingerSoft\AggridBundle\Grid\GridTypeExtensionInterface;
use StingerSoft\AggridBundle\Grid\GridTypeInterface;
use StingerSoft\AggridBundle\Helper\InstanceHelperTrait;

class DependencyInjectionExtension implements DependencyInjectionExtensionInterface
{
    use InstanceHelperTrait;

    /** @var ContainerInterface */
    protected $typeContainer;

    /** @var array<string, mixed> */
    protected $parameters = [];

    /** @var array<string, GridTypeExtensionInterface[]> */
    protected $gridTypeExtensions = [];

    /** @var array<string, ColumnTypeExtensionInterface[]> */
    protected $columnTypeExtensions = [];

    /** @var array<string, FilterTypeExtensionInterface[]> */
    protected $filterTypeExtensions = [];

    /**
     * @param ContainerInterface             $typeContainer
     * @param array<string, GridTypeExtensionInterface[]>   $gridTypeExtensions
     * @param array<string, ColumnTypeExtensionInterface[]> $columnTypeExtensions
     * @param array<string, FilterTypeExtensionInterface[]> $filterTypeExtensions
     */
    public function __construct(
        ContainerInterface $typeContainer,
        array $gridTypeExtensions,
        array $columnTypeExtensions,
        array $filterTypeExtensions,
    ) {
        $this->typeContainer = $typeContainer;
        $this->gridTypeExtensions = $gridTypeExtensions;
        $this->columnTypeExtensions = $columnTypeExtensions;
        $this->filterTypeExtensions = $filterTypeExtensions;
    }

    public function resolveGridType(string $type): GridTypeInterface
    {
        return $this->resolveType($type, GridTypeInterface::class);
    }

    public function resolveColumnType(string $type): ColumnTypeInterface
    {
        return $this->resolveType($type, ColumnTypeInterface::class);
    }

    public function resolveComponentType(string $type): ComponentTypeInterface
    {
        return $this->resolveType($type, ComponentTypeInterface::class);
    }

    public function resolveFilterType(string $type): FilterTypeInterface
    {
        return $this->resolveType($type, FilterTypeInterface::class);
    }

    /**
     * @return GridTypeExtensionInterface[]
     */
    public function resolveGridTypeExtensions(string $type): array
    {
        if (array_key_exists($type, $this->gridTypeExtensions)) {
            return $this->gridTypeExtensions[$type];
        }
        return [];
    }

    /**
     * @return ColumnTypeExtensionInterface[]
     */
    public function resolveColumnTypeExtensions(string $type): array
    {
        if (array_key_exists($type, $this->columnTypeExtensions)) {
            return $this->columnTypeExtensions[$type];
        }
        return [];
    }

    /**
     * @return FilterTypeExtensionInterface[]
     */
    public function resolveFilterTypeExtensions(string $type): array
    {
        if (array_key_exists($type, $this->filterTypeExtensions)) {
            return $this->filterTypeExtensions[$type];
        }
        return [];
    }

    public function setParameter(string $key, $value): void
    {
        $this->parameters[$key] = $value;
    }

    public function getParameter(string $key, $default = null)
    {
        return $this->parameters[$key] ?? $default;
    }

    /**
     * @param string $type
     * @param string $typeInterfaceClassName
     * @return mixed|object
     * @throws ReflectionException
     * @throws InvalidArgumentTypeException
     */
    protected function resolveType(string $type, string $typeInterfaceClassName)
    {
        if ($this->typeContainer->has($type)) {
            return $this->typeContainer->get($type);
        }
        return $this->createTypeInstance($type, $typeInterfaceClassName);
    }

}
