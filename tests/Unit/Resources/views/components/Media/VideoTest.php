<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Media;

use Shopware\Core\Content\Media\MediaEntity;
use Twig\Environment;
use Twig\TwigFilter;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class VideoTest extends ComponentRenderTestCase
{
    public function testRendersSourceWithStartFragmentAndDefaultPreload(): void
    {
        $html = $this->render('<twig:ViewsTheme:Media:Video :media="media" class="extra" controls />', $this->media());

        self::assertStringContainsString('<source src="https://shop.test/video.mp4#t=0.001" type="video/mp4">', $html);
        self::assertStringContainsString('preload="metadata"', $html);
        self::assertMatchesRegularExpression('/class="vi-media-video extra"/', $html);
        self::assertMatchesRegularExpression('/\scontrols[\s>]/', $html);
        self::assertStringContainsString('title="Video title"', $html);
    }

    public function testCoverMediaBecomesPosterWithoutPreloading(): void
    {
        $media = $this->media();
        $cover = new MediaEntity();
        $cover->setId('cover');
        $cover->setUrl('https://shop.test/cover.jpg');
        $media->addExtension('videoCoverMedia', $cover);

        $html = $this->render('<twig:ViewsTheme:Media:Video :media="media" preload="auto" />', $media);

        self::assertStringContainsString('poster="https://shop.test/cover.jpg"', $html);
        self::assertStringContainsString('preload="none"', $html);
        self::assertStringNotContainsString('preload="auto"', $html);
    }

    public function testAutoplayIsMutedAndInline(): void
    {
        $html = $this->render('<twig:ViewsTheme:Media:Video :media="media" :autoplay="true" :loop="true" />', $this->media());

        foreach (['autoplay', 'loop', 'muted', 'playsinline'] as $attribute) {
            self::assertMatchesRegularExpression('/\s' . $attribute . '[\s>]/', $html);
        }
    }

    public function testEmptyAttributesAreDropped(): void
    {
        $html = $this->render('<twig:ViewsTheme:Media:Video :media="media" title="" />', $this->media());

        self::assertStringNotContainsString('title=', $html);
    }

    public function testRendersNothingWithoutMedia(): void
    {
        self::assertSame('', trim($this->render('<twig:ViewsTheme:Media:Video />', null)));
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFilter(new TwigFilter('sw_encode_media_url', static fn (MediaEntity $media): ?string => $media->getUrl()));
    }

    private function media(): MediaEntity
    {
        $media = new MediaEntity();
        $media->setId('video');
        $media->setUrl('https://shop.test/video.mp4');
        $media->setMimeType('video/mp4');
        $media->setTranslated(['title' => 'Video title']);

        return $media;
    }

    private function render(string $template, ?MediaEntity $media): string
    {
        return $this->renderComponent($template, ['media' => $media], [
            'ViewsTheme:Media:Video' => ['Media', 'Video'],
        ]);
    }
}
