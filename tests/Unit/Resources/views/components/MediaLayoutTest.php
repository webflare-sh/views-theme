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
    public function testFullWidthSliderDotsCancelTheBaseTranslation(): void
    {
        $css = file_get_contents(\dirname(__DIR__, 5) . '/src/Resources/app/storefront/src/scss/component/image-slider.scss');
        self::assertIsString($css);
        self::assertStringContainsString('grid-row: 1 / 2;', $this->css('Cms/ImageSlider'));
        self::assertStringContainsString('--vi-slider-nav-position: static;', $css);
        self::assertMatchesRegularExpression('/\.tns-nav\s*\{[^}]*width:\s*100%[^}]*left:\s*0;[^}]*transform:\s*none;\s*margin:\s*0;/', $css);
        self::assertMatchesRegularExpression('/\.tns-nav-active\s*\{[^}]*--vi-slider-dot-bg:\s*var\(--primary\)/', $css);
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
