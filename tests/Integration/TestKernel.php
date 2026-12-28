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

namespace StingerSoft\AggridBundle\Tests\Integration;

use Composer\InstalledVersions;
use Doctrine\Bundle\DoctrineBundle\DoctrineBundle;
use Knp\Bundle\PaginatorBundle\KnpPaginatorBundle;
use Psr\Log\NullLogger;
use StingerSoft\AggridBundle\Service\GridServiceInterface;
use StingerSoft\AggridBundle\StingerSoftAggridBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * Application with nothing but the bundle and what it needs
 */
class TestKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new TwigBundle(), new DoctrineBundle(), new KnpPaginatorBundle(), new StingerSoftAggridBundle()];
    }

    protected function configureContainer(ContainerBuilder $container, LoaderInterface $loader): void
    {
        $container->loadFromExtension('framework', [
            'test'                  => true,
            'secret'                => 'test',
            'http_method_override'  => false,
            'handle_all_throwables' => true,
            'php_errors'            => ['log' => true],
            'default_locale'        => 'en',
            'translator'            => ['fallbacks' => ['en']],
            'router'                => ['utf8' => true],
        ]);
        // Would write to stderr otherwise
        $container->register('logger', NullLogger::class);
        // Nothing uses the service here, it would be removed
        $container->setAlias('test.grid_service', GridServiceInterface::class)->setPublic(true);
        $container->loadFromExtension('twig', ['strict_variables' => true, 'paths' => [dirname(__DIR__) . '/Fixtures/templates' => 'test']]);
        $orm = [
            'mappings' => ['Fixtures' => [
                'type'   => 'attribute',
                'dir'    => dirname(__DIR__) . '/Fixtures',
                'prefix' => 'StingerSoft\AggridBundle\Tests\Fixtures',
            ]],
        ];
        // Options which exist in DoctrineBundle 2 only, their defaults are deprecated
        if (version_compare(InstalledVersions::getVersion('doctrine/doctrine-bundle'), '3', '<')) {
            $orm += ['auto_generate_proxy_classes' => true, 'enable_lazy_ghost_objects' => true, 'controller_resolver' => ['auto_mapping' => false]];
            if (PHP_VERSION_ID >= 80400) {
                $orm['enable_native_lazy_objects'] = true;
            }
        }
        $container->loadFromExtension('doctrine', [
            'dbal' => ['driver' => 'pdo_sqlite', 'memory' => true],
            'orm'  => $orm,
        ]);
        $container->loadFromExtension('stinger_soft_aggrid', ['licenseKey' => 'test-license']);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('beers', '/beers');
    }

    public function getProjectDir(): string
    {
        return sys_get_temp_dir() . '/stinger-aggrid-bundle/' . self::VERSION;
    }
}
