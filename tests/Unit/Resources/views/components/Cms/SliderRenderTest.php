<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use DOMDocument;
use DOMXPath;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Shopware\Core\Content\Media\MediaEntity;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Cms\Slider;
use Webflare\ViewsTheme\Struct\SliderSlide;
use Webflare\ViewsTheme\Struct\SliderStruct;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\MediaRenderTestCase;

final class SliderRenderTest extends MediaRenderTestCase
{
    private const SLIDE_COMPONENTS = [
        'ViewsTheme:Cms:Slider:Slide' => ['Cms', 'Slider', 'Slide'],
        'ViewsTheme:Media' => ['Media'],
        'ViewsTheme:Button' => ['Button'],
    ];

    public function testPostMountFiltersBeforeCountingAndValidatesAutoplay(): void
    {
        $slider = new Slider();
        $usable = $this->slide();
        $slider->items = [null, new SliderSlide('empty', 'Title', 'h2', '', []), $usable];
        $slider->autoplay = true;
        $slider->autoplayInterval = 1.5;
        $slider->postMount([]);

        self::assertSame([$usable], $slider->items);
        self::assertFalse($slider->autoplay);
        self::assertSame(5000, $slider->autoplayInterval);
    }

    public function testEmptySliderSuppressesBothCmsWrappers(): void
    {
        self::assertSame('', trim($this->slider([
            new SliderSlide('blank', " \u{00a0}", 'h2', '', ['desktop' => $this->photo()]),
            new SliderSlide('missing', 'Title', 'h2', '', []),
        ], ['mobile' => ['width' => 3, 'height' => 2]])));
    }

    public function testAspectRatioUsesScopedMobileFirstBreakpoints(): void
    {
        $html = $this->slider([$this->slide()], [
            'desktop' => ['width' => 27, 'height' => 11],
            'tablet' => ['width' => 4, 'height' => 3],
            'mobile' => ['width' => 5, 'height' => 7],
        ]);
        $this->assertClasses($html, 'vi-cms-element', 'g-col-md-12', 'g-col-lg-1');
        self::assertStringContainsString('data-cms-element-id="slot"', $html);
        self::assertMatchesRegularExpression(
            '/<style>\s*\[data-cms-element-id="slot"\] \{ --vi-cms-slider-aspect-ratio: 5 \/ 7; \}'
            . '\s*@media \(min-width: 768px\).*?4 \/ 3;.*?@media \(min-width: 1024px\).*?27 \/ 11;.*?<\/style>/s',
            $html,
        );
        self::assertStringNotContainsString('style="--vi-cms-slider', $html);
    }

    public function testIncompleteOrInvalidRatioInheritsAndUnsafeIdSuppressesStyles(): void
    {
        $items = [$this->slide()];
        $ratios = [
            'mobile' => ['width' => 3, 'height' => 2],
            'tablet' => ['width' => 4, 'height' => null],
            'desktop' => ['width' => '3; color: red', 'height' => 4],
        ];
        $html = $this->slider($items, $ratios);
        self::assertStringContainsString('--vi-cms-slider-aspect-ratio: 3 / 2;', $html);
        self::assertStringNotContainsString('@media', $html);
        self::assertStringNotContainsString('color: red', $html);
        self::assertStringNotContainsString('<style>', $this->slider($items, $ratios, 'bad slot'));
        self::assertStringNotContainsString('<style>', $this->slider($items, ['tablet' => ['width' => 1, 'height' => 0]]));
    }

    public function testSingleImageHasNoPictureOrRotationControls(): void
    {
        $html = $this->slider([$this->slide()]);
        $this->assertClasses($html, 'vi-cms-slider-slide__image', 'vi-media', 'object-fit-cover');
        self::assertStringContainsString('srcset="/thumbnail.jpg 800w"', $html);
        self::assertStringContainsString('alt="Flowers"', $html);
        self::assertStringNotContainsString('<picture', $html);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Control', $html);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Autoplay', $html);
        self::assertStringNotContainsString('ViewsTheme:Carousel:Dot', $html);
        self::assertStringNotContainsString('vi-carousel__navigation', $html);
        self::assertStringNotContainsString('content-after-target', $html);
    }

    public function testFirstUsableSlideTakesPriorityAndCarouselCountsOnlyUsableSlides(): void
    {
        $html = $this->slider([
            new SliderSlide('invalid', '  ', 'h2', '', ['mobile' => $this->photo()]),
            $this->slide(),
            $this->slide(),
        ]);
        $xpath = $this->xpath($html);
        self::assertCount(2, $xpath->query('//img'));
        self::assertCount(1, $xpath->query('(//img)[1][@loading="eager" and @fetchpriority="high"]'));
        self::assertCount(1, $xpath->query('(//img)[2][@loading="lazy" and not(@fetchpriority)]'));
        self::assertCount(1, $xpath->query('//a[@href="#content-after-target-block"]'));
        self::assertCount(1, $xpath->query('//div[@id="content-after-target-block"]'));
        self::assertCount(2, $xpath->query('//button[@data-component="ViewsTheme:Carousel:Control"]'));
        self::assertCount(2, $xpath->query('//button[@data-component="ViewsTheme:Carousel:Dot"]'));
        $row = '//*[@id="vi-carousel-slot"]/div[contains(@class, "vi-carousel__navigation--outside")]';
        $button = $row . '/div[@role="group"]/following-sibling::*[1][@data-component="ViewsTheme:Carousel:Autoplay"]';
        self::assertCount(1, $xpath->query($button . '[@aria-controls="vi-carousel-slot-track"]'));
        self::assertSame('', $xpath->evaluate('normalize-space(' . $button . ')'));

        $options = json_decode($xpath->evaluate('string(//*[@id="vi-carousel-slot"]/@data-component-options)'), true, flags: JSON_THROW_ON_ERROR);
        self::assertSame(3500, $options['autoplayTimeout']);
        self::assertTrue($options['autoSlide']);
        self::assertTrue($options['rewind']);
        self::assertTrue($options['keyboard']);
        self::assertTrue($options['mouseDrag']);
        self::assertFalse($options['autoHeight']);
    }

    public function testPictureSwitchesBackToMobileImageOnDesktop(): void
    {
        $a = $this->photo();
        $b = new MediaEntity();
        $b->setId('second');
        $b->setMimeType('image/jpeg');
        $b->setUrl('/second.jpg');
        $html = $this->slider([
            new SliderSlide('aba', 'Title', 'h1', '', ['mobile' => $a, 'tablet' => $b, 'desktop' => $a]),
            new SliderSlide('ba', 'Title', 'h2', '', ['tablet' => $b, 'desktop' => $a]),
            new SliderSlide('aa', 'Title', 'h3', '', ['mobile' => $a, 'desktop' => $a]),
        ]);
        $xpath = $this->xpath($html);
        self::assertCount(2, $xpath->query('//picture'));
        self::assertCount(3, $xpath->query('//source'));
        self::assertCount(1, $xpath->query('(//source)[1][@media="(min-width: 1024px)" and @srcset="/thumbnail.jpg 800w" and @sizes="100vw"]'));
        self::assertCount(1, $xpath->query('(//source)[2][@media="(min-width: 768px)" and @srcset="/second.jpg"]'));
        self::assertCount(1, $xpath->query('(//source)[3][@media="(min-width: 1024px)"]'));
        self::assertCount(1, $xpath->query('(//img)[1][@src="/original.jpg"]'));
        self::assertCount(1, $xpath->query('(//img)[2][@src="/second.jpg"]'));
    }

    public function testSlideLinksUseEscapedTextAndOnlyOneDestination(): void
    {
        $media = ['mobile' => $this->photo()];
        $html = $this->slider([
            new SliderSlide('full', 'Visit', 'h1', '', $media, '/a', true),
            new SliderSlide('cta', 'Read', 'h6', '', $media, '/b', true, 'button', " \u{00a0} "),
            new SliderSlide('cta2', 'Shop', 'h4', '', $media, '/c', false, 'button', '<b>Shop</b>'),
            new SliderSlide('gone', '<b>Title</b>', 'script', '', $media, null, true, 'button'),
        ]);
        $xpath = $this->xpath($html);
        $items = '//*[@data-component="ViewsTheme:Carousel:Item"]';
        self::assertCount(3, $xpath->query($items . '//a'));
        self::assertCount(1, $xpath->query('//h1/a[@href="/a" and .="Visit" and contains(@class, "stretched-link")]'));
        self::assertCount(2, $xpath->query('//a[@target="_blank" and @rel="noopener noreferrer"]'));
        self::assertCount(1, $xpath->query('//h6[normalize-space(.)="Read"]/following-sibling::a[@href="/b"]/span[normalize-space(.)="viewsTheme.cms.slider.buttonLabel"]'));
        self::assertCount(0, $xpath->query('//a//a | //a//button | //script'));
        self::assertCount(1, $xpath->query('//h2[normalize-space(.)="<b>Title</b>"]'));
        self::assertStringContainsString('&lt;b&gt;Shop&lt;/b&gt;', $html);
    }

    public function testDescriptionsRenderSanitizedRichTextAndOmitEmptyEditorMarkup(): void
    {
        $media = ['mobile' => $this->photo()];
        $description = '<p>See <strong>more</strong></p><ul><li><a href="/info">Info</a></li></ul><script>alert(1)</script>';
        $xpath = $this->xpath($this->slider([
            new SliderSlide('rich', 'Visit', 'h2', $description, $media, '/shop'),
            new SliderSlide('plain', 'Read', 'h2', 'Books & gifts', $media),
            new SliderSlide('empty', 'Shop', 'h2', '<p>&nbsp;<br></p>', $media),
        ]));

        $copy = '//div[contains(@class, "vi-cms-slider-slide__description")]';
        self::assertCount(2, $xpath->query($copy));
        self::assertCount(1, $xpath->query($copy . '/p/strong[.="more"]'));
        self::assertCount(1, $xpath->query($copy . '/ul/li/a[@href="/info"]'));
        self::assertCount(1, $xpath->query($copy . '[normalize-space(.)="Books & gifts"]'));
        self::assertCount(0, $xpath->query('//script | //a//a'));
    }

    public function testSlideAllowsNestedAttributesAndBlockOverrides(): void
    {
        $html = $this->renderComponent(
            <<<'TWIG'
            <twig:ViewsTheme:Cms:Slider:Slide :slide="item" image:class="custom" image:id="hero">
                <twig:block name="title"><h3>New heading</h3></twig:block>
            </twig:ViewsTheme:Cms:Slider:Slide>
            TWIG,
            ['item' => $this->slide()],
            self::SLIDE_COMPONENTS,
        );

        $this->assertClasses($html, 'vi-media', 'custom');
        self::assertStringContainsString('id="hero"', $html);
        self::assertStringContainsString('<h3>New heading</h3>', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        parent::extendEnvironment($twig);
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));
    }

    private function xpath(string $html): DOMXPath
    {
        $document = new DOMDocument();
        $document->loadHTML($html, \LIBXML_NOERROR);

        return new DOMXPath($document);
    }

    private function photo(): MediaEntity
    {
        $media = $this->image();
        $media->setId('first');
        $media->setMimeType('image/jpeg');

        return $media;
    }

    private function slide(): SliderSlide
    {
        return new SliderSlide('slide', 'Title', 'h2', '', ['desktop' => $this->photo()]);
    }

    /** @param list<SliderSlide> $items */
    private function slider(array $items, array $ratios = [], string $slotId = 'slot'): string
    {
        $slot = new CmsSlotEntity();
        $slot->setId($slotId);
        $slot->setType('views-slider');
        $slot->setSlot('content');
        $slot->setTranslated(['config' => [
            'aspectRatio' => ['source' => 'static', 'value' => $ratios],
            'autoplay' => ['source' => 'static', 'value' => true],
            'autoplayInterval' => ['source' => 'static', 'value' => 3500],
        ]]);
        $slot->setData(new SliderStruct($items));

        return $this->renderComponent(
            <<<'TWIG'
            <twig:ViewsTheme:Cms:Block :block="block">
                {% include '@Storefront/storefront/block/cms-block-views-slider.html.twig' %}
            </twig:ViewsTheme:Cms:Block>
            TWIG,
            ['block' => [
                'id' => 'block',
                'type' => $slot->getType(),
                'slots' => new CmsSlotCollection([$slot]),
                'sectionPosition' => 'sidebar',
            ]],
            [
                ...self::SLIDE_COMPONENTS,
                'ViewsTheme:Cms:Block' => ['Cms', 'Block'],
                'ViewsTheme:Cms:Element' => ['Cms', 'Element'],
                'ViewsTheme:Grid' => ['Grid'],
                'ViewsTheme:Skip:Target' => ['Skip', 'Target'],
                'ViewsTheme:Carousel' => ['Carousel'],
                'ViewsTheme:Carousel:Autoplay' => ['Carousel', 'Autoplay'],
                'ViewsTheme:Carousel:Item' => ['Carousel', 'Item'],
                'ViewsTheme:Carousel:Control' => ['Carousel', 'Control'],
                'ViewsTheme:Carousel:Dots' => ['Carousel', 'Dots'],
                'ViewsTheme:Carousel:Dot' => ['Carousel', 'Dot'],
                'ViewsTheme:Control' => ['Control'],
            ],
            classComponents: ['ViewsTheme:Cms:Slider' => [
                'class' => Slider::class,
                'factory' => static fn () => new Slider(),
                'template' => ['Cms', 'Slider'],
                'post_mount' => ['postMount'],
            ]],
        );
    }
}
