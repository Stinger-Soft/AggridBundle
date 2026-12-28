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

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StingerSoft\AggridBundle\Column\AbridgedStringColumnType;
use StingerSoft\AggridBundle\Column\EmailColumnType;
use StingerSoft\AggridBundle\Column\StringColumnType;
use StingerSoft\AggridBundle\Column\TemplatedColumnType;
use StingerSoft\AggridBundle\Tests\Fixtures\Beer;
use StingerSoft\AggridBundle\Tests\Fixtures\ColumnGridType;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Filesystem\Filesystem;

/**
 * Values are user input. Columns rendered as HTML must escape them, unless they are declared as HTML.
 */
class EscapingTest extends TestCase
{
    private const ATTACK = '<img src=x onerror="alert(1)"> & more';

    private const ESCAPED = '&lt;img src=x onerror=&quot;alert(1)&quot;&gt; &amp; more';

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
        restore_exception_handler();
    }

    /**
     * @param class-string         $type
     * @param array<string, mixed> $options
     */
    private function render(string $type, array $options, string $title = self::ATTACK): string
    {
        $grid = $this->container->get('test.grid_service')->createGrid(ColumnGridType::class, [new Beer($title, 4.9, new \DateTime('2020-01-01'))], [
            'column_type'    => $type,
            'column_options' => $options,
        ]);
        $configuration = json_decode((string) $grid->createConfigurationResponse()->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $cell = json_decode($configuration['aggrid']['rowData'], true, 512, JSON_THROW_ON_ERROR)[0]['title'];
        return (string) $cell['displayValue'];
    }

    /**
     * @return iterable<string, array{class-string, array<string, mixed>}>
     */
    public static function provideColumns(): iterable
    {
        yield 'link' => [StringColumnType::class, ['route' => '/beer']];
        yield 'link of a delegate' => [StringColumnType::class, ['route' => static fn() => '/beer']];
        yield 'email' => [EmailColumnType::class, []];
        yield 'line breaks' => [StringColumnType::class, ['nl2br' => true]];
        yield 'line breaks in a link' => [StringColumnType::class, ['nl2br' => true, 'route' => '/beer']];
        yield 'abridged, short enough' => [AbridgedStringColumnType::class, []];
        yield 'abridged, short enough, no line breaks' => [AbridgedStringColumnType::class, ['nl2br' => false]];
        yield 'abridged in a link' => [AbridgedStringColumnType::class, ['route' => '/beer']];
    }

    /**
     * @param class-string         $type
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideColumns')]
    public function testValuesAreEscapedOnce(string $type, array $options): void
    {
        $html = $this->render($type, $options);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString(self::ESCAPED, $html);
    }

    /**
     * @param class-string         $type
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideColumns')]
    public function testTrustedHtmlIsKept(string $type, array $options): void
    {
        self::assertStringContainsString('<b>Pils</b>', $this->render($type, $options + ['html_value' => true], '<b>Pils</b>'));
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function provideAbridgedOptions(): iterable
    {
        yield 'default' => [[]];
        yield 'no line breaks' => [['nl2br' => false]];
        yield 'full screen' => [['fullscreen' => true]];
        yield 'full screen, no line breaks' => [['fullscreen' => true, 'nl2br' => false]];
    }

    /**
     * The tooltip is HTML itself (data-html), so the browser must get escaped text after decoding the attribute.
     *
     * @param array<string, mixed> $options
     */
    #[DataProvider('provideAbridgedOptions')]
    public function testAbridgedTextAndTooltipAreEscaped(array $options): void
    {
        $html = $this->render(AbridgedStringColumnType::class, $options + ['max' => 35, 'wrap' => false, 'tooltip_wrap' => false, 'tooltipMax' => 500], self::ATTACK . "\nsecond line");
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="utf-8"?><body>' . $html . '</body>');
        self::assertCount(0, $document->getElementsByTagName('img'));

        $title = $document->getElementsByTagName('div')->item(0)?->getAttribute('title') ?? '';
        self::assertStringContainsString(self::ESCAPED, $title);
        self::assertStringNotContainsString('<img', $title);
        self::assertSame($options['nl2br'] ?? true, str_contains($title, '<br />'));
    }

    public function testUrlAndAttributesAreEscaped(): void
    {
        $html = $this->render(StringColumnType::class, ['route' => static fn() => '/beer?a=1&b="><script>'], 'Pils');
        self::assertSame('<a href="/beer?a=1&amp;b=&quot;&gt;&lt;script&gt;" >Pils</a>', $html);

        $html = $this->render(StringColumnType::class, ['route' => static fn() => ['route' => 'beers', 'route_params' => [], 'attr' => ['title' => '"><script>']]], 'Pils');
        self::assertStringContainsString('title="&quot;&gt;&lt;script&gt;"', $html);
    }

    public function testTemplatesAreKeptInLinks(): void
    {
        $html = $this->render(TemplatedColumnType::class, ['template' => '@test/title.html.twig', 'route' => '/beer', 'mapped' => true]);
        self::assertSame('<a href="/beer" ><b>' . self::ESCAPED . '</b></a>', $html);
    }
}
