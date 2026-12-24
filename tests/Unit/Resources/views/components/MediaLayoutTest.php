<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use DOMDocument;
use DOMXPath;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Product\Box;
use Webflare\ViewsTheme\Resources\views\components\Product\Carousel;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class MediaLayoutTest extends ComponentRenderTestCase
{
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
    }

    public function testAutoplaySharesNavigationWithDotsAndCanStandAlone(): void
    {
        $render = fn (string $props): string => $this->renderComponent(
            '<twig:ViewsTheme:Carousel id="slides" :controls="false" autoplay:class="custom" ' . $props . ' />',
            [],
            [
                'ViewsTheme:Carousel' => ['Carousel'],
                'ViewsTheme:Carousel:Autoplay' => ['Carousel', 'Autoplay'],
                'ViewsTheme:Carousel:Dots' => ['Carousel', 'Dots'],
                'ViewsTheme:Carousel:Dot' => ['Carousel', 'Dot'],
            ],
        );

        foreach ([':slideCount="3"', ':slideCount="1" :autoSlide="true" dots="inside"'] as $props) {
            $html = $render($props);
            self::assertStringNotContainsString('ViewsTheme:Carousel:Autoplay', $html);
            self::assertStringNotContainsString('vi-carousel__navigation', $html);
        }

        foreach (['inside', 'outside', 'none', null] as $dots) {
            $html = $render(':autoSlide="true"' . ($dots === null ? '' : ' :slideCount="3" dots="' . $dots . '"'));
            $document = new DOMDocument();
            $document->loadHTML($html, \LIBXML_NOERROR);
            $xpath = new DOMXPath($document);
            $placement = $dots === 'inside' ? 'inside' : 'outside';
            $row = '//*[@id="slides-track"]/following-sibling::div[contains(@class, "vi-carousel__navigation--' . $placement . '")]';
            $button = $row . '/button[@data-component="ViewsTheme:Carousel:Autoplay"]';
            self::assertCount(1, $xpath->query($button . '[@type="button" and @hidden and @aria-controls="slides-track"]'));
            self::assertSame('viewsTheme.carousel.pause', $xpath->evaluate('string(' . $button . '/@aria-label)'));
            self::assertStringContainsString('"playLabel":"viewsTheme.carousel.play"', html_entity_decode($html));
            $classes = $xpath->evaluate('string(' . $button . '/@class)');
            foreach (['custom', 'bg-transparent', 'border-0'] as $class) {
                self::assertStringContainsString($class, $classes);
            }
            self::assertDoesNotMatchRegularExpression('/vi-control|position-absolute|rounded-circle/', $classes);
            if ($dots === 'inside' || $dots === 'outside') {
                self::assertCount(3, $xpath->query($button . '/preceding-sibling::*[1][@role="group"]/button[@data-component="ViewsTheme:Carousel:Dot"]'));
            } else {
                self::assertCount(1, $xpath->query($row . '/*'));
            }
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
        self::assertStringContainsString('vi-carousel__navigation--outside', $html);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Autoplay', $html);
        self::assertStringContainsString('--vi-carousel-slides-base: 1', $html);
        self::assertStringNotContainsString('column-gap-', $html);
        self::assertSame(3, substr_count($html, 'aria-controls="slides-track"'));
        self::assertSame(1, substr_count($html, 'aria-current="true"'));
        self::assertSame(2, substr_count($html, 'aria-current="false"'));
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
}
