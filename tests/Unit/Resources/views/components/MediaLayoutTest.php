<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Product\Box;
use Webflare\ViewsTheme\Resources\views\components\Product\Carousel;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class MediaLayoutTest extends ComponentRenderTestCase
{
    public function testNoLegacySliderInSource(): void
    {
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(\dirname(__DIR__, 5) . '/src'));
        $matches = [];
        foreach ($files as $file) {
            if ($file->isFile() && preg_match('/tns-|base-?slider|tiny[- ]?slider|data-(?:product|image|gallery)-slider/i', file_get_contents($file->getPathname()))) {
                $matches[] = $file->getPathname();
            }
        }
        self::assertSame([], $matches);
    }

    public function testSlideCountsAndTrackStyle(): void
    {
        $render = fn (string $props): string => $this->renderComponent(
            '<twig:ViewsTheme:Carousel :controls="false" ' . $props . ' />',
            [],
            ['ViewsTheme:Carousel' => ['Carousel']],
        );

        foreach (['', 'slides="auto"', ':slides="0"', ':slides="-1"', ':slides="2.5"', ':slides="true"', 'slides="2px"'] as $props) {
            $html = $render($props);
            self::assertStringNotContainsString('vi-carousel-slides', $html);
            self::assertStringNotContainsString('style=', $html);
            self::assertStringContainsString('"keyboard":false', html_entity_decode($html));
        }

        foreach ([2 => ':slides="2"', 3 => 'slides="3"'] as $count => $props) {
            $html = $render($props);
            self::assertStringContainsString('style="--vi-carousel-slides-base: ' . $count . '"', $html);
            self::assertStringContainsString('column-gap-3 column-gap-md-4', $html);
        }

        $html = $render(':slides="{ base: 1, md: 2, lg: 3 }" track:style="color: red"');
        self::assertSame(1, substr_count($html, 'style='));
        self::assertStringContainsString('style="--vi-carousel-slides-base: 1; --vi-carousel-slides-md: 2; --vi-carousel-slides-lg: 3; color: red"', $html);
        foreach (['base', 'md', 'lg'] as $point) {
            self::assertStringContainsString('data-vi-carousel-slides-' . $point, $html);
        }
        self::assertDoesNotMatchRegularExpression('/vi-carousel-slides-(sm|xl|xxl)/', $html);

        $html = $render(':slides="{ sm: 0, md: \'2\', lg: -1, xl: \'auto\', xxl: 1.5, unknown: 9 }"');
        self::assertStringContainsString('style="--vi-carousel-slides-md: 2; --vi-carousel-slides-xl: initial"', $html);
        self::assertStringContainsString('data-vi-carousel-slides-xl', $html);
        self::assertDoesNotMatchRegularExpression('/vi-carousel-slides-(base|sm|lg|xxl|unknown)/', $html);
        self::assertStringNotContainsString('@media (min-width:', $this->css('Carousel'));
        foreach (['html', 'cva'] as $suffix) {
            self::assertStringNotContainsString('layout', file_get_contents(\dirname(__DIR__, 5) . '/src/Resources/views/components/Carousel.' . $suffix . '.twig'));
        }
    }

    public function testFullWidthPagination(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Carousel id="slides" :slides="1" gap="none" dots="outside" :slideCount="3" controlPlacement="none" />',
            [],
            [
                'ViewsTheme:Carousel' => ['Carousel'],
                'ViewsTheme:Carousel:Dots' => ['Carousel', 'Dots'],
                'ViewsTheme:Carousel:Dot' => ['Carousel', 'Dot'],
            ],
        );
        self::assertStringContainsString('vi-carousel--grid', $html);
        self::assertStringContainsString('--vi-carousel-slides-base: 1', $html);
        self::assertStringNotContainsString('column-gap-', $html);
        self::assertSame(3, substr_count($html, 'aria-controls="slides-track"'));
        self::assertSame(1, substr_count($html, 'aria-current="true"'));
        self::assertSame(2, substr_count($html, 'aria-current="false"'));
        self::assertStringContainsString('grid-area: 2 / 1', $this->css('Carousel'));
        self::assertStringContainsString('--vi-carousel-snap-stop: always', $this->css('Carousel'));
    }

    public function testGalleryKeepsItsOwnDotIdentity(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Gallery:Dot :index="1" :total="2" :active="true" />',
            [],
            [
                'ViewsTheme:Gallery:Dot' => ['Gallery', 'Dot'],
                'ViewsTheme:Carousel:Dot' => ['Carousel', 'Dot'],
            ],
        );

        self::assertStringContainsString('data-component="ViewsTheme:Gallery:Dot"', $html);
        self::assertStringContainsString('vi-gallery-dot', $html);
        self::assertStringContainsString('vi-carousel-dot', $html);
        self::assertStringContainsString('aria-current="true"', $html);
    }

    public function testProductControlsShareTheCoverRow(): void
    {
        $css = $this->css('Product/Carousel');
        self::assertMatchesRegularExpression('/\.vi-carousel__controls\s*\{\s*grid-area: 1 \/ 1;/', $css);
        self::assertStringContainsString('grid-template-rows: subgrid', $css);
        self::assertDoesNotMatchRegularExpression('/height:|block-size:|--vi-carousel-item-w/', $css);
        self::assertDoesNotMatchRegularExpression('/\.vi-carousel__controls\s*\{[^}]*(height|block-size):/', $this->css('Carousel'));

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Product:Carousel :products="products" />',
            ['products' => [['id' => 'one']]],
            [
                'ViewsTheme:Carousel' => ['Carousel'],
                'ViewsTheme:Carousel:Item' => ['Carousel', 'Item'],
                'ViewsTheme:Carousel:Control' => 'stub',
                'ViewsTheme:Product:Cover' => 'cover',
                'ViewsTheme:Product:Box:Header' => 'stub',
                'ViewsTheme:Product:Box:Body' => 'stub',
                'ViewsTheme:Product:Box:Footer' => 'stub',
            ],
            ['stub' => '<span></span>', 'cover' => '{% props product, sizes %}<a {{ attributes }}></a>'],
            [
                'ViewsTheme:Product:Carousel' => [
                    'class' => Carousel::class,
                    'factory' => static fn () => new Carousel(),
                    'template' => ['Product', 'Carousel'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Product:Box' => [
                    'class' => Box::class,
                    'factory' => fn () => new Box(new SalesChannelContextAccessor(new RequestStack()), $this->createStub(SystemConfigService::class)),
                    'template' => ['Product', 'Box'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        foreach (['vi-product-carousel__carousel', 'vi-product-carousel__item', 'vi-product-carousel__box'] as $class) {
            self::assertMatchesRegularExpression('/class="(?=[^"]*' . $class . ')[^"]*d-grid/', $html);
        }
        self::assertStringContainsString('align-self-center', $html);
        self::assertStringContainsString('vi-carousel__controls', $html);
        self::assertDoesNotMatchRegularExpression('/vi-carousel__controls[^"]*position-absolute/', $html);
    }

    public function testDefaultControlsStillSpanTheCarousel(): void
    {
        $html = $this->renderComponent('<twig:ViewsTheme:Carousel />', [], [
            'ViewsTheme:Carousel' => ['Carousel'],
            'ViewsTheme:Carousel:Control' => 'stub',
        ], ['stub' => '<button></button>']);

        self::assertMatchesRegularExpression('/vi-carousel__controls[^"]*position-absolute top-0 start-0 end-0 bottom-0/', $html);
    }

    public function testStandardCoversReserveSpaceWithoutOverridingIntrinsicDimensions(): void
    {
        $css = $this->css('Product/Cover');
        self::assertMatchesRegularExpression('/&:not\([^{}]*standard[^{}]*\[width\]\[height\]\)\s*\{\s*aspect-ratio:/', $css);
        self::assertStringContainsString('--vi-image-ar: auto 1 / 1', $css);
    }

    private function css(string $component): string
    {
        $css = file_get_contents(\dirname(__DIR__, 5) . '/src/Resources/views/components/' . $component . '.css');
        self::assertIsString($css);

        return $css;
    }
}
