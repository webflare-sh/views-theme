<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Shopware\Core\Content\Media\Aggregate\MediaThumbnail\MediaThumbnailCollection;

final class MediaTest extends MediaRenderTestCase
{
    public function testRendersResponsiveLazyImageWithTranslatedAlt(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Media :media="image" class="rounded" />',
            ['image' => $this->image()],
            ['ViewsTheme:Media' => ['Media']],
        );

        $this->assertClasses($html, 'vi-media', 'img-fluid', 'rounded');
        self::assertStringContainsString('src="/original.jpg"', $html);
        self::assertStringContainsString('srcset="/thumbnail.jpg 800w"', $html);
        self::assertStringContainsString('sizes="100vw"', $html);
        self::assertStringContainsString('loading="lazy"', $html);
        self::assertStringContainsString('alt="Flowers"', $html);
    }

    public function testCallerMayOverrideAltLoadingAndSizes(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Media :media="image" alt="" loading="eager" :sizes="sizes" data-test="override" />',
            ['image' => $this->image(), 'sizes' => ['default' => '50vw']],
            ['ViewsTheme:Media' => ['Media']],
        );

        self::assertStringContainsString('alt=""', $html);
        self::assertStringNotContainsString('Flowers', $html);
        self::assertStringContainsString('loading="eager"', $html);
        self::assertStringNotContainsString('loading="lazy"', $html);
        self::assertStringContainsString('sizes="50vw"', $html);
        self::assertStringContainsString('data-test="override"', $html);
    }

    public function testMissingAltAndThumbnailsLeaveAnOriginalImageWithEmptyAlt(): void
    {
        $image = $this->image();
        $image->setTranslated([]);
        $image->setThumbnails(new MediaThumbnailCollection());
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Media :media="image" />',
            ['image' => $image],
            ['ViewsTheme:Media' => ['Media']],
        );

        self::assertStringContainsString('src="/original.jpg"', $html);
        self::assertStringContainsString('alt=""', $html);
        self::assertStringNotContainsString('srcset=', $html);
    }
}
