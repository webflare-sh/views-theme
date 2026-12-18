<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use PHPUnit\Framework\TestCase;
use Webflare\ViewsTheme\Resources\views\components\Product\Carousel;

final class MediaLayoutTest extends TestCase
{
    public function testFullWidthSliderDotsCancelTheBaseTranslation(): void
    {
        $css = $this->css('Cms/ImageSlider');
        self::assertMatchesRegularExpression('/\.tns-nav\s*\{[^}]*width:\s*100%[^}]*left:\s*0;[^}]*transform:\s*none;/', $css);
        self::assertMatchesRegularExpression('/\.tns-nav-active\s*\{[^}]*background:\s*var\(--primary\)/', $css);
    }

    public function testOnlyProductControlsUseTheSquareMediaHeight(): void
    {
        self::assertStringContainsString('block-size: var(--vi-carousel-controls-h, auto)', $this->css('Carousel'));
        self::assertStringContainsString(
            '--vi-carousel-controls-h: var(--vi-carousel-item-w, ' . Carousel::DEFAULT_ITEM_WIDTH . ')',
            $this->css('Product/Carousel'),
        );
        self::assertStringNotContainsString('--vi-carousel-controls-h', $this->css('Gallery/Canvas'));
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
