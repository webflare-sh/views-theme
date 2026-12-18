<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Gallery;

use PHPUnit\Framework\Attributes\DataProvider;
use Shopware\Core\Content\Media\MediaEntity;
use Shopware\Core\Content\Media\MediaType\VideoType;
use Twig\Environment;
use Twig\Node\Node;
use Twig\Token;
use Twig\TokenParser\AbstractTokenParser;
use Twig\TwigFilter;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class SlideTest extends ComponentRenderTestCase
{
    /**
     * @return iterable<string, array{?string, string, string}>
     */
    public static function videoTitleProvider(): iterable
    {
        yield 'media title wins' => ['Video title', 'Product name', 'title="Video title"'];
        yield 'fallback title when media has no title' => [null, 'Product name', 'title="Product name"'];
        yield 'fallback title when media title is empty' => ['', 'Product name', 'title="Product name"'];
        yield 'no title without fallback title' => [null, '', ''];
    }

    #[DataProvider('videoTitleProvider')]
    public function testVideoTitleFallsBackToFallbackTitle(?string $mediaTitle, string $fallbackTitle, string $expected): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Gallery:Slide :media="media" :fallbackTitle="fallbackTitle" />',
            ['media' => $this->video($mediaTitle), 'fallbackTitle' => $fallbackTitle],
            [
                'ViewsTheme:Gallery:Slide' => ['Gallery', 'Slide'],
                'ViewsTheme:Media:Video' => ['Media', 'Video'],
            ],
        );

        self::assertStringContainsString('<video', $html);
        if ($expected === '') {
            self::assertStringNotContainsString('title=', $html);
        } else {
            self::assertStringContainsString($expected, $html);
        }
    }

    public function testGalleryPassesFallbackTitleToItsSlides(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Gallery :medias="[media]" fallbackTitle="Product name" />',
            ['media' => $this->video(null)],
            [
                'ViewsTheme:Gallery' => ['Gallery'],
                'ViewsTheme:Gallery:Canvas' => ['Gallery', 'Canvas'],
                'ViewsTheme:Gallery:Slide' => ['Gallery', 'Slide'],
                'ViewsTheme:Media:Video' => ['Media', 'Video'],
                'ViewsTheme:Carousel' => ['Carousel'],
                'ViewsTheme:Carousel:Item' => ['Carousel', 'Item'],
            ],
        );

        self::assertStringContainsString('--vi-carousel-slides-base: 1', $html);
        self::assertStringContainsString('data-vi-carousel-single', $html);
        self::assertStringNotContainsString('column-gap-', $html);
        self::assertStringNotContainsString('tabindex=', $html);
        self::assertStringContainsString('title="Product name"', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        // The image branch is not rendered here; only make the core thumbnail tag parseable.
        $twig->addTokenParser(new class extends AbstractTokenParser {
            public function parse(Token $token): Node
            {
                while (!$this->parser->getStream()->nextIf(Token::BLOCK_END_TYPE)) {
                    $this->parser->getStream()->next();
                }

                return new Node();
            }

            public function getTag(): string
            {
                return 'sw_thumbnails';
            }
        });
        $twig->addFilter(new TwigFilter('sw_encode_media_url', static fn (MediaEntity $media): ?string => $media->getUrl()));
    }

    private function video(?string $title): MediaEntity
    {
        $media = new MediaEntity();
        $media->setId('video');
        $media->setUrl('https://shop.test/video.mp4');
        $media->setMimeType('video/mp4');
        $media->setMediaType(new VideoType());
        $media->setTranslated($title === null ? [] : ['title' => $title]);

        return $media;
    }
}
