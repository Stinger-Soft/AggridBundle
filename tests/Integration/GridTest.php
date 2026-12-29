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

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StingerSoft\AggridBundle\Grid\GridType;
use StingerSoft\AggridBundle\Tests\Fixtures\Beer;
use StingerSoft\AggridBundle\Tests\Fixtures\BeerGridType;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;

/**
 * Builds grids with the services of a real container
 */
class GridTest extends TestCase
{
    private TestKernel $kernel;

    private ContainerInterface $container;

    protected function setUp(): void
    {
        $this->kernel = new TestKernel('test', true);
        (new Filesystem())->mkdir($this->kernel->getProjectDir());
        $this->kernel->boot();
        $this->container = $this->kernel->getContainer()->get('test.service_container');
    }

    protected function tearDown(): void
    {
        $projectDir = $this->kernel->getProjectDir();
        $this->kernel->shutdown();
        (new Filesystem())->remove($projectDir);
        // Symfony registers its handler while booting
        restore_exception_handler();
    }

    /**
     * @return Beer[]
     */
    private static function createBeers(): array
    {
        return [
            new Beer('Hemelinger', 4.9, new \DateTime('2020-01-01')),
            new Beer('Haake Beck', 4.8, new \DateTime('2020-02-01')),
            new Beer('Haake Beck Kräusen', 5.1, new \DateTime('2020-03-01'), false),
        ];
    }

    private function createQueryBuilder(): QueryBuilder
    {
        $em = $this->container->get(EntityManagerInterface::class);
        (new SchemaTool($em))->createSchema($em->getMetadataFactory()->getAllMetadata());
        foreach (self::createBeers() as $beer) {
            $em->persist($beer);
        }
        $em->flush();
        return $em->getRepository(Beer::class)->createQueryBuilder('beer');
    }

    public function testInlineGrid(): void
    {
        $grid = $this->container->get('test.grid_service')->createGrid(BeerGridType::class, self::createBeers());
        $configuration = json_decode((string) $grid->createConfigurationResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);

        self::assertSame(['ID', 'Title', 'Strength', 'Brewed at', 'Available'], array_column($configuration['aggrid']['columnDefs'], 'headerName'));
        $rows = json_decode($configuration['aggrid']['rowData'], true, 512, JSON_THROW_ON_ERROR);
        self::assertSame(['Hemelinger', 'Haake Beck', 'Haake Beck Kräusen'], array_map(static fn(array $row) => $row['title']['value'], $rows));
        self::assertArrayHasKey('stinger', $configuration);
    }

    public function testRenderedGrid(): void
    {
        // The template asks for the locale of the current request
        $this->container->get('request_stack')->push(new Request());
        $grid = $this->container->get('test.grid_service')->createGrid(BeerGridType::class, self::createBeers());
        $html = $this->container->get('twig')->createTemplate('{{ aggrid_grid_render(grid) }}')->render(['grid' => $grid->createView()]);

        self::assertStringContainsString('<script', $html);
        self::assertStringContainsString('Hemelinger', $html);
    }

    public function testColumnsFillTheGrid(): void
    {
        $this->container->get('request_stack')->push(new Request());
        $grid = $this->container->get('test.grid_service')->createGrid(BeerGridType::class, self::createBeers(), ['autoResizeColumns' => GridType::COLUMN_AUTO_SIZE_TO_FIT]);
        $html = $this->container->get('twig')->createTemplate('{{ aggrid_grid_render(grid) }}')->render(['grid' => $grid->createView()]);

        // "api" is the property of the class StingerSoftAggrid
        self::assertStringContainsString('.api.sizeColumnsToFit()', $html);
        self::assertStringNotContainsString('getGridApi', $html);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string[]}>
     */
    public static function provideRequests(): iterable
    {
        yield 'order' => [['sortModel' => [['colId' => 'title', 'sort' => 'desc']]], ['Hemelinger', 'Haake Beck Kräusen', 'Haake Beck']];
        yield 'page' => [['startRow' => 1, 'endRow' => 2], ['Haake Beck']];
        yield 'search' => [['search' => 'Beck'], ['Haake Beck', 'Haake Beck Kräusen']];
        yield 'filter' => [['filterModel' => ['title' => ['filterType' => 'text', 'type' => 'contains', 'filter' => 'Kräu']]], ['Haake Beck Kräusen']];
    }

    /**
     * @param array<string, mixed> $parameters
     * @param string[]             $expectedTitles
     */
    #[DataProvider('provideRequests')]
    public function testServerSideGrid(array $parameters, array $expectedTitles): void
    {
        $grid = $this->container->get('test.grid_service')->createGrid(BeerGridType::class, $this->createQueryBuilder(), [
            'dataMode' => GridType::DATA_MODE_ENTERPRISE,
            'ajax_url' => '/beers',
        ]);
        $grid->handleRequest(new Request([], ['agGrid' => $parameters + ['gridId' => '#beers', 'startRow' => 0, 'endRow' => 10]]));
        self::assertTrue($grid->isSubmitted());

        $data = json_decode((string) $grid->createJsonDataResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        self::assertSame($expectedTitles, array_map(static fn(array $item) => $item['title']['value'], $data['items']));
    }

    public function testSideBarOptions(): void
    {
        $service = $this->container->get('test.grid_service');
        $view = $service->createGrid(BeerGridType::class, [], ['sideBarOptions' => ['position' => 'left']])->createView();
        self::assertSame('left', $view->vars['sideBarOptions']['position']);

        $this->expectException(\Symfony\Component\OptionsResolver\Exception\InvalidOptionsException::class);
        $service->createGrid(BeerGridType::class, [], ['sideBarOptions' => ['position' => 'top']]);
    }
}
