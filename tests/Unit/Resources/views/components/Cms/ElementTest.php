<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Finder\Finder;
use Twig\Environment;
use Twig\TokenParser\IncludeTokenParser;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class ElementTest extends ComponentRenderTestCase
{
    private bool $guest = false;

    private const MEDIA = ['url' => '/film', 'mimeType' => 'video/mp4', 'translated' => ['alt' => 'Alt', 'title' => 'Title']];

    public static function elements(): iterable
    {
        yield 'text' => ['text', ['<strong>Rich</strong>', 'justify-content-center']];
        yield 'html' => ['html', ['<strong>Rich</strong>']];
        yield 'category-name' => ['category-name', ['<h1', '<strong>Rich</strong>']];
        yield 'product-name' => ['product-name', ['<h1', 'itemprop="name"']];
        yield 'category-navigation' => ['category-navigation', ['level-0', 'category-navigation']];
        yield 'image' => ['image', ['loading="lazy"', 'alt="Alt"', 'title="Title"']];
        yield 'manufacturer-logo' => ['manufacturer-logo', ['product-detail-manufacturer-logo', 'alt="Alt"']];
        yield 'image-slider' => ['image-slider', ['ViewsTheme:Carousel:Item', 'content-after-target-block', 'decoding="sync"']];
        yield 'video' => ['video', ['role="button"', 'preload="metadata"', 'type="video/mp4"']];
        yield 'youtube-video' => ['youtube-video', ['www.youtube.com/embed/42?', 'hl=de', 'controls=0']];
        yield 'vimeo-video' => ['vimeo-video', ['player.vimeo.com/video/42?', 'texttrack=de-DE', 'controls=false']];
        yield 'product-box' => ['product-box', ['card:default', 'justify-content-center']];
        yield 'product-listing' => ['product-listing', ['products:result', 'frontend.views-theme.listing.category.filter-options']];
        yield 'wishlist-listing' => ['wishlist-listing', ['wishlist:result', 'widgets.wishlist.pagelet']];
    }

    #[DataProvider('elements')]
    public function testSlotAndBridge(string $type, array $expected): void
    {
        $html = $this->slot($type);
        self::assertStringContainsString('data-cms-element-id="slot"', $html);
        foreach ($expected as $fragment) {
            self::assertStringContainsString($fragment, $html);
        }
        self::assertStringContainsString(trim($this->slot($type, direct: true)), $html);
    }

    public function testExistingCoreElementsUseThemeBridges(): void
    {
        $types = ['buy-box', 'cross-selling', 'form', 'image-gallery', 'product-description-reviews', 'product-slider', 'sidebar-filter'];
        foreach ($types as $type) {
            $bridge = 'storefront/element/cms-element-' . $type . '.html.twig';
            self::assertFileExists(\dirname(__DIR__, 6) . '/src/Resources/views/' . $bridge);
            $html = $this->renderComponent(
                '<twig:ViewsTheme:Cms:Element :element="element" :block="block"></twig:ViewsTheme:Cms:Element>',
                ['element' => ['type' => $type, 'id' => 'slot'], 'block' => []],
                ['ViewsTheme:Cms:Element' => ['Cms', 'Element']],
                ['@Storefront/' . $bridge => 'theme:{{ element.type }}'],
            );
            self::assertStringContainsString('theme:' . $type, $html);
        }
    }

    public function testStorefrontTemplatesDoNotTargetTheirOwnNamespace(): void
    {
        $templates = Finder::create()->files()->name('*.twig')->in(\dirname(__DIR__, 6) . '/src/Resources/views');
        foreach ($templates as $template) {
            self::assertDoesNotMatchRegularExpression(
                '#\{%[-~]?\s*(?:sw_include|include|sw_extends)\s+["\']@ViewsTheme/#',
                $template->getContents(),
                $template->getRelativePathname(),
            );
        }
    }

    public function testExtensionFallback(): void
    {
        self::assertStringContainsString('custom:passed', $this->slot('custom'));
        self::assertSame('', trim($this->slot('absent')));
    }

    public function testWishlistPageletAndGuest(): void
    {
        $this->guest = true;
        self::assertStringNotContainsString('widgets.wishlist.pagelet', $this->slot('wishlist-listing'));
        $html = $this->renderComponent(
            "{% include '@Storefront/storefront/element/cms-element-wishlist-listing.html.twig' %}",
            ['searchResult' => ['total' => 0]],
            ['ViewsTheme:Cms:WishlistListing' => ['Cms', 'WishlistListing'], 'ViewsTheme:Wishlist:Listing' => 'wishlist'],
            ['wishlist' => '{% props searchResult, boxLayout %}{{ boxLayout }}:{{ searchResult.total }}'],
        );
        self::assertSame('wishlist:0', trim($html));
    }

    public function testListingConfiguration(): void
    {
        $html = $this->slot('product-listing', ['boxLayout' => 'image', 'displayMode' => 'cover']);
        self::assertStringContainsString('frontend.views-theme.listing.category.aggregations', $html);
        self::assertStringContainsString('image data-product-display-mode="cover"', $html);
        self::assertStringContainsString('slot', $this->slot('product-listing', [], ['listing' => []], true));
    }

    public function testEmptyDisplayModeIsOmitted(): void
    {
        foreach (['product-listing', 'product-box'] as $type) {
            foreach ([[], ['displayMode' => '']] as $settings) {
                self::assertStringNotContainsString('data-product-display-mode', $this->slot($type, $settings), $type);
            }
        }
    }

    public function testStaticHeadingsAndCard(): void
    {
        self::assertStringNotContainsString('<h1', $this->slot('category-name', ['content' => true]));
        self::assertStringContainsString('<span', $this->slot('product-name', ['content' => true]));
        self::assertStringContainsString('card:minimal data-product-display-mode="contain"', $this->slot('product-box', ['boxLayout' => 'minimal', 'displayMode' => 'contain']));
        self::assertSame('', trim($this->slot('product-box', [], ['product' => null])));
    }

    public function testImageOptions(): void
    {
        $html = $this->slot('image', [
            'displayMode' => 'cover', 'url' => '/go', 'ariaLabel' => 'Visit', 'newTab' => true,
            'isDecorative' => true, 'fetchPriorityHigh' => true,
        ]);
        foreach (['--vi-frame-min-h: 340px', 'href="/go"', 'aria-label="Visit"', 'target="_blank"', 'alt=""', 'fetchpriority="high"', 'data-object-fit="cover"'] as $fragment) {
            self::assertStringContainsString($fragment, $html);
        }
        self::assertStringNotContainsString('align-items-center', $html);
        self::assertStringContainsString('justify-content-end', $this->slot('image', ['horizontalAlign' => 'flex-end']));
        self::assertStringNotContainsString('<style>', $this->slot('image', ['displayMode' => 'cover', 'minHeight' => '1px;}']));
    }

    public function testManufacturerFallback(): void
    {
        $data = ['manufacturer' => ['translated' => ['link' => 'shop.test', 'name' => 'Brand']]];
        $html = $this->slot('manufacturer-logo', [], $data);
        self::assertStringContainsString('href="https://shop.test"', $html);
        self::assertStringContainsString('Brand', $html);
        self::assertStringNotContainsString('<img', $html);
        $data['manufacturer']['media'] = self::MEDIA;
        $html = $this->slot('manufacturer-logo', ['url' => '/local'], $data);
        self::assertStringContainsString('href="/local"', $html);
        self::assertStringContainsString('alt="Brand"', $html);
    }

    public function testSlider(): void
    {
        $html = $this->slot('image-slider', [
            'displayMode' => 'cover', 'minHeight' => '230 px', 'autoSlide' => true, 'speed' => 500,
            'autoplayTimeout' => 3000, 'navigationArrows' => 'outside', 'navigationDots' => 'inside',
            'useFetchPriorityOnFirstItem' => true,
        ]);
        foreach (['--vi-slider-min-h: 230px', 'object-fit-cover', 'vi-carousel--outside', 'ViewsTheme:Carousel:Control', 'aria-label="Visit"', 'fetchpriority="high"', 'target="_blank"'] as $fragment) {
            self::assertStringContainsString($fragment, $html);
        }
        $options = $this->options($html, 'component');
        self::assertStringContainsString('rounded-0', $html);
        self::assertStringContainsString('aria-controls="vi-carousel-slot-track"', $html);
        self::assertTrue($options['mouseDrag']);
        self::assertTrue($options['autoSlide']);
        self::assertSame(1, substr_count($html, 'data-component="ViewsTheme:Carousel:Autoplay"'));
        self::assertStringContainsString('aria-live="off"', $html);
        self::assertStringContainsString('href="/go"', $html);
        self::assertStringContainsString('rel="noopener"', $html);
        self::assertStringContainsString('href="#content-after-target-block"', $html);
        self::assertSame(1, substr_count($html, 'fetchpriority="high"'));
        self::assertSame(2, substr_count($this->slot('image-slider', ['isDecorative' => true]), 'alt=""'));
        self::assertSame(3000, $options['autoplayTimeout']);
        self::assertSame(500, $options['speed']);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Control', $this->slot('image-slider', ['navigationArrows' => 'none']));
    }

    public function testSingleSlideOmitsNavigationAndRotation(): void
    {
        $html = $this->slot('image-slider', [
            'autoSlide' => true, 'navigationArrows' => 'outside', 'navigationDots' => 'inside',
            'displayMode' => 'cover', 'minHeight' => '200px; color: red',
        ], ['sliderItems' => [['media' => self::MEDIA]]]);

        self::assertStringNotContainsString('ViewsTheme:Carousel:Control', $html);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Autoplay', $html);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Dot', $html);
        self::assertStringNotContainsString('--vi-slider-min-h', $html);
        self::assertStringContainsString('alt="Alt"', $html);
        self::assertFalse($this->options($html, 'component')['autoSlide']);
    }

    public function testSliderModesAndNavigation(): void
    {
        foreach (['standard', 'cover', 'contain', 'stretch'] as $mode) {
            foreach (['inside', 'outside', 'none'] as $arrows) {
                foreach (['inside', 'outside', 'none'] as $dots) {
                    $html = $this->slot('image-slider', [
                        'displayMode' => $mode, 'minHeight' => '180px',
                        'navigationArrows' => $arrows, 'navigationDots' => $dots,
                    ]);
                    $options = $this->options($html, 'component');
                    self::assertStringContainsString('--vi-carousel-slides-base: 1', $html);
                    self::assertStringNotContainsString('column-gap-', $html);
                    self::assertStringNotContainsString('layout=', $html);
                    self::assertTrue($options['keyboard']);
                    self::assertStringContainsString('aria-live="polite"', $html);
                    self::assertSame($dots === 'inside', str_contains($html, 'vi-carousel__navigation--inside'));
                    self::assertSame($arrows === 'inside', str_contains($html, 'vi-carousel--inside'));
                    self::assertSame($mode === 'standard', $options['autoHeight']);
                    self::assertSame($mode === 'cover', str_contains($html, '--vi-slider-min-h: 180px'));
                    self::assertSame($mode === 'contain', str_contains($html, 'object-fit-contain'));
                    self::assertSame($arrows !== 'none', str_contains($html, 'ViewsTheme:Carousel:Control'));
                    self::assertSame($arrows === 'outside', str_contains($html, 'vi-carousel--outside'));
                    self::assertSame($dots !== 'none', str_contains($html, 'ViewsTheme:Carousel:Dot'));
                    self::assertSame($dots === 'outside', str_contains($html, 'vi-carousel__navigation--outside'));
                }
            }
        }
    }

    public function testVideoUsesFrameMode(): void
    {
        $html = $this->slot('video', ['displayMode' => 'cover', 'minHeight' => '270px']);
        self::assertStringContainsString('--vi-frame-min-h: 270px', $html);
        self::assertStringContainsString('object-fit-cover', $html);
        self::assertStringContainsString('object-fit-contain', $this->slot('video', ['displayMode' => 'contain']));
    }

    public function testVideoCoverSuppressesAutoplay(): void
    {
        $config = ['autoPlay' => true, 'loop' => true, 'playsInline' => true, 'showControls' => true];
        $html = $this->slot('video', $config);
        foreach (['preload="auto"', 'autoplay', 'muted', 'loop', 'playsinline', 'controls'] as $fragment) {
            self::assertStringContainsString($fragment, $html);
        }
        $html = $this->slot('video', $config + ['showCover' => true], [
            'media' => self::MEDIA + ['extensions' => ['videoCoverMedia' => ['url' => '/poster']]],
        ]);
        self::assertStringContainsString('poster="/poster"', $html);
        self::assertStringContainsString('preload="none"', $html);
        self::assertStringNotContainsString('autoplay', $html);
    }

    public function testConsent(): void
    {
        foreach (['youtube-video', 'vimeo-video'] as $type) {
            $html = $this->slot($type, [
                'needsConfirmation' => true, 'advancedPrivacyMode' => true, 'iframeTitle' => 'Clip',
                'autoPlay' => true, 'autoplay' => true, 'loop' => true, 'start' => 2, 'end' => 8,
                'doNotTrack' => true, 'color' => '#ffeeaa',
            ]);
            self::assertStringNotContainsString('<iframe', $html);
            $options = $this->options($html, 'cms-gdpr-video-element');
            self::assertSame($type, $options['cookieName']);
            self::assertSame('Clip', $options['iframeTitle']);
            self::assertSame('component.cms.vimeo.acceptButtonLabel', $options['confirmButtonText']);
            foreach ($type === 'youtube-video' ? ['youtube-nocookie.com', 'playlist=42', 'start=2', 'end=8', 'autoplay=1'] : ['dnt=1', 'color=ffeeaa', 'autoplay=true'] as $part) {
                self::assertStringContainsString($part, $options['videoUrl']);
            }
        }
    }

    public function testOnlyActiveBranchExpands(): void
    {
        $leaf = ['category' => ['id' => 'current', 'translated' => ['name' => 'Leaf'], 'seoUrl' => '/leaf', 'shouldOpenInNewTab' => true]];
        $tree = [
            ['category' => ['id' => 'parent', 'type' => 'folder', 'translated' => ['name' => 'Parent']], 'children' => [$leaf]],
            ['category' => ['id' => 'other'], 'children' => [$leaf]],
        ];
        $html = $this->slot('category-navigation', [], ['tree' => $tree]);
        self::assertSame(1, substr_count($html, 'aria-current="page"'));
        self::assertStringContainsString('level-1', $html);
        self::assertStringContainsString('target="_blank"', $html);
        self::assertStringContainsString('Parent</span>', $html);
    }

    private function options(string $html, string $plugin): array
    {
        self::assertSame(1, preg_match('/data-' . $plugin . '-options="([^"]+)"/', $html, $matches));

        return json_decode(html_entity_decode($matches[1]), true, flags: JSON_THROW_ON_ERROR);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addGlobal('app', ['request' => ['locale' => 'de-DE']]);
        $twig->addGlobal('context', ['customer' => ['guest' => $this->guest]]);
        $twig->addGlobal('shopware', ['navigation' => ['id' => 'current', 'pathIdList' => ['parent']]]);
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => $route));
        $twig->addFilter(new TwigFilter('sw_encode_media_url', static fn (array $media): string => $media['url']));
        $twig->addTokenParser(new class extends IncludeTokenParser {
            public function getTag(): string
            {
                return 'sw_thumbnails';
            }
        });
    }

    private function slot(string $type, array $settings = [], array $data = [], bool $direct = false): string
    {
        $config = array_map(static fn ($value) => ['value' => $value], $settings + ['verticalAlign' => 'center', 'videoID' => '42']);
        $config['content']['isStatic'] = $settings['content'] ?? false;
        $image = ['media' => self::MEDIA];
        $element = [
            'id' => 'slot', 'type' => $type, 'config' => $config,
            'fieldConfig' => ['elements' => $config], 'translated' => ['config' => $config],
            'data' => $data + [
                'content' => '<strong>Rich</strong>', 'media' => self::MEDIA, 'product' => true,
                'listing' => ['name' => 'result', 'currentFilters' => ['navigationId' => 'nav']],
                'sliderItems' => [$image + ['url' => '/go', 'newTab' => true, 'ariaLabel' => 'Visit'], $image],
            ],
        ];
        $components = [
            'ViewsTheme:Skip:Target' => ['Skip', 'Target'],
            'ViewsTheme:Carousel' => ['Carousel'],
            'ViewsTheme:Control' => ['Control'],
        ];
        foreach (['Control', 'Item', 'Dots', 'Dot', 'Autoplay'] as $name) {
            $components['ViewsTheme:Carousel:' . $name] = ['Carousel', $name];
        }
        foreach (['Element', 'Aligned', 'Text', 'Html', 'CategoryName', 'ProductName', 'CategoryNavigation', 'ProductBox', 'ProductListing', 'WishlistListing', 'Image', 'ManufacturerLogo', 'MediaFrame', 'ImageSlider', 'Video', 'YouTubeVideo', 'VimeoVideo', 'EmbeddedVideo'] as $name) {
            $components['ViewsTheme:Cms:' . $name] = ['Cms', $name];
        }
        $thumbnail = '<img{% for key, value in attributes %} {{ key }}="{{ value }}"{% endfor %}>';
        $entry = $direct ? "{% include '@Storefront/storefront/element/cms-element-$type.html.twig' %}"
            : '<twig:ViewsTheme:Cms:Element :element="element" :block="block" :includeVars="{ extra: \'passed\' }"></twig:ViewsTheme:Cms:Element>';

        return $this->renderComponent($entry, ['element' => $element, 'block' => ['id' => 'block']], $components + [
            'ViewsTheme:Product:Box' => 'card',
            'ViewsTheme:Product:Listing' => 'listing',
            'ViewsTheme:Wishlist:Listing' => 'wishlist',
        ], [
            'card' => '{% props layout %}card:{{ layout }}{{ attributes.only("data-product-display-mode") }}',
            'listing' => '{% props searchResult, boxLayout, params, filterOptionsUrl = null, aggregationsUrl = null %}
                products:{{ searchResult.name }}:{{ filterOptionsUrl }}:{{ aggregationsUrl }}:{{ params.slots }}
                {{ boxLayout }}{{ attributes.only("data-product-display-mode") }}',
            'wishlist' => '{% props searchResult, resultsUrl = null %}wishlist:{{ searchResult.name }}:{{ resultsUrl }}',
            'cms-image-thumbnails' => $thumbnail,
            'cms-image-slider-thumbnails' => $thumbnail,
            'cms-video-placeholder' => $thumbnail,
            '@Storefront/storefront/element/cms-element-custom.html.twig' => '{{ element.type }}:{{ extra }}',
        ]);
    }
}
