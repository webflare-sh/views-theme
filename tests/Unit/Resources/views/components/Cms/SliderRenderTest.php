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
        $slider->items = [null, new SliderSlide('empty', '', 'h2', '', []), $usable];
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
            new SliderSlide('missing', '', 'h2', 'Description only', []),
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
            '/<style>\s*\[data-cms-element-id="slot"\] \{\s*--vi-cms-slider-aspect-ratio: 5 \/ 7;\s*\}'
            . '\s*@media \(min-width: 768px\).*?4 \/ 3;.*?@media \(min-width: 1024px\).*?27 \/ 11;.*?<\/style>/s',
            $html,
        );
        self::assertStringNotContainsString('style="--vi-cms-slider', $html);
    }

    public function testScopedMaxHeightInheritsOnTabletAndOverridesOnDesktop(): void
    {
        $html = $this->slider(
            [$this->slide(), $this->slide()],
            ['mobile' => ['width' => 4, 'height' => 5]],
            maxHeight: ['mobile' => 360, 'tablet' => null, 'desktop' => 640],
        );
        self::assertMatchesRegularExpression(
            '/<style>\s*\[data-cms-element-id="slot"\] \{\s*--vi-cms-slider-aspect-ratio: 4 \/ 5;\s*--vi-cms-slider-max-h: 360px;\s*\}'
            . '\s*@media \(min-width: 1024px\) \{\s*\[data-cms-element-id="slot"\] \{\s*--vi-cms-slider-max-h: 640px;\s*\}\s*\}/',
            $html,
        );
        self::assertStringNotContainsString('style="--vi-cms-slider', $html);
        $this->assertClasses($html, 'vi-cms-slider-slide__scroll', 'min-h-0', 'overflow-y-auto');
        $this->assertClasses($html, 'vi-cms-slider-slide__content', 'flex-shrink-0', 'justify-content-center');
    }

    public function testDisablingAutoRestoresSavedPixelsOnlyForThatViewport(): void
    {
        $limits = [
            'mobile' => ['pixels' => 360, 'auto' => false],
            'tablet' => ['pixels' => 480, 'auto' => true],
            'desktop' => ['pixels' => 640, 'auto' => false],
        ];
        $html = $this->slider([$this->slide()], maxHeight: $limits);
        self::assertMatchesRegularExpression(
            '/--vi-cms-slider-max-h: 360px;.*?@media \(min-width: 768px\).*?--vi-cms-slider-max-h: none;'
            . '.*?@media \(min-width: 1024px\).*?--vi-cms-slider-max-h: 640px;/s',
            $html,
        );
        self::assertStringNotContainsString('480px', $html);

        $limits['tablet']['auto'] = false;
        $restored = $this->slider([$this->slide()], maxHeight: $limits);
        self::assertSame(
            str_replace('--vi-cms-slider-max-h: none;', '--vi-cms-slider-max-h: 480px;', $this->xpath($html)->evaluate('string(//style)')),
            $this->xpath($restored)->evaluate('string(//style)'),
        );
    }

    public function testOnlyBooleanTrueEnablesAutoAndBlankPixelsInherit(): void
    {
        $html = $this->slider([$this->slide()], maxHeight: [
            'mobile' => ['pixels' => 360, 'auto' => 'true'],
            'tablet' => ['pixels' => null, 'auto' => false],
            'desktop' => ['pixels' => null, 'auto' => true],
        ]);
        self::assertStringContainsString('--vi-cms-slider-max-h: 360px;', $html);
        self::assertStringNotContainsString('@media (min-width: 768px)', $html);
        self::assertMatchesRegularExpression('/@media \(min-width: 1024px\).*?--vi-cms-slider-max-h: none;/s', $html);
    }

    public function testAutoClearsInheritedMaxHeightUntilAnotherOverride(): void
    {
        $limits = ['mobile' => 360, 'tablet' => 'auto'];
        $html = $this->slider([$this->slide()], maxHeight: $limits);
        self::assertMatchesRegularExpression(
            '/<style>\s*\[data-cms-element-id="slot"\] \{\s*--vi-cms-slider-max-h: 360px;\s*\}'
            . '\s*@media \(min-width: 768px\) \{\s*\[data-cms-element-id="slot"\] \{\s*--vi-cms-slider-max-h: none;\s*\}\s*\}\s*<\/style>/',
            $html,
        );

        $html = $this->slider([$this->slide()], maxHeight: $limits + ['desktop' => 640]);
        self::assertMatchesRegularExpression(
            '/--vi-cms-slider-max-h: 360px;.*?@media \(min-width: 768px\).*?--vi-cms-slider-max-h: none;'
            . '.*?@media \(min-width: 1024px\).*?--vi-cms-slider-max-h: 640px;/s',
            $html,
        );
    }

    public function testTabletMaxHeightLeavesMobileUncappedAndAppliesToDesktopWithoutValidOverride(): void
    {
        foreach ([['tablet' => 480], ['tablet' => 480, 'desktop' => 0]] as $limits) {
            $html = $this->slider([$this->slide()], maxHeight: $limits);
            self::assertMatchesRegularExpression(
                '/<style>\s*@media \(min-width: 768px\).*?--vi-cms-slider-max-h: 480px;\s*\}\s*\}\s*<\/style>/s',
                $html,
            );
            self::assertStringNotContainsString('--vi-cms-slider-aspect-ratio', $html);
        }
    }

    public function testInvalidMaxHeightsAndUnsafeSlotIdsSuppressStyles(): void
    {
        $items = [$this->slide()];
        foreach ([
            '100',
            ['mobile' => 0, 'tablet' => -5, 'desktop' => 1.5],
            ['mobile' => true, 'tablet' => '200', 'desktop' => '500px; color: red'],
            ['mobile' => 'Auto', 'tablet' => 'auto ', 'desktop' => 'none'],
            [
                'mobile' => ['pixels' => 'auto', 'auto' => 1],
                'tablet' => ['pixels' => -5, 'auto' => 'true'],
                'desktop' => ['pixels' => '100px; color: red', 'auto' => false],
            ],
        ] as $invalid) {
            self::assertStringNotContainsString('<style>', $this->slider($items, maxHeight: $invalid));
        }
        self::assertStringNotContainsString('<style>', $this->slider($items, slotId: 'bad slot', maxHeight: ['mobile' => 100]));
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

    public function testSlideAlignmentAppliesToTitleDescriptionAndButtonTogether(): void
    {
        $alignments = ['start', 'center', 'end'];
        $html = $this->slider(array_map(static fn (string $alignment) => new SliderSlide(
            $alignment, $alignment, 'h2', '<p>Copy</p>', [], '/shop', linkStyle: 'button', alignment: $alignment,
        ), $alignments));
        $xpath = $this->xpath($html);
        foreach ($alignments as $alignment) {
            $content = '//div[contains(@class, "vi-cms-slider-slide__content") and h2[normalize-space(.)="' . $alignment . '"]]';
            self::assertCount(1, $xpath->query($content . '[div/p[.="Copy"] and a[@href="/shop"]]'));
            $classes = explode(' ', $xpath->evaluate('string(' . $content . '/@class)'));
            self::assertContains('justify-content-center', $classes);
            self::assertContains('align-items-' . $alignment, $classes);
            self::assertContains('text-' . $alignment, $classes);
        }
    }

    public function testSlideColorsUseRenderedIndexesAndKeepWhiteTextAndButtons(): void
    {
        $html = $this->slider([
            new SliderSlide('empty', '', 'h1', '', [], backgroundColor: '#bad'),
            new SliderSlide('intro', 'Intro', 'h1', '<p>Copy</p>', [], '/shop', backgroundColor: '#fff'),
            new SliderSlide('photo', 'Photo', 'h2', '', ['desktop' => $this->photo()], backgroundColor: '#aaa'),
            new SliderSlide('dark', 'Dark', 'h2', '', [], '/dark', linkStyle: 'button', backgroundColor: '#112233'),
            new SliderSlide('light', 'Light', 'h2', '', [], '/light', linkStyle: 'button', backgroundColor: '#fF0A'),
        ]);
        self::assertSame(3, substr_count($html, '--vi-cms-slider-slide-bg:'));
        foreach ([0 => '#fff', 2 => '#112233', 3 => '#fF0A'] as $index => $color) {
            self::assertStringContainsString(
                '[data-cms-element-id="slot"] [data-vi-cms-slider-slide="' . $index . '"] { --vi-cms-slider-slide-bg: ' . $color . '; }',
                $html,
            );
        }
        $xpath = $this->xpath($html);
        self::assertCount(0, $xpath->query('//*[@style and contains(@style, "--vi-cms-slider-slide-bg")]'));
        self::assertCount(0, $xpath->query('//*[@data-vi-cms-slider-slide and contains(@class, "bg-dark")]'));
        self::assertCount(1, $xpath->query('//*[@data-vi-cms-slider-slide="0"]//h1[contains(@class, "text-white")]/a[contains(@class, "text-white")]'));
        self::assertCount(1, $xpath->query('//*[@data-vi-cms-slider-slide="0"]//div[contains(@class, "text-white")]//p[.="Copy"]'));
        self::assertCount(1, $xpath->query('//h2[contains(@class, "text-white") and normalize-space(.)="Photo"]'));
        self::assertCount(1, $xpath->query('//*[@data-vi-cms-slider-slide="2"]//a[contains(@class, "btn-white")]'));
        self::assertCount(1, $xpath->query('//*[@data-vi-cms-slider-slide="3"]//a[contains(@class, "btn-white")]'));
    }

    public function testSlideColorEscapesCssAndStyleClosingTags(): void
    {
        $html = $this->slider([
            new SliderSlide('intro', 'Intro', 'h2', '', [], backgroundColor: '#123;}body{color:red}</style><script>'),
        ]);
        self::assertStringContainsString(
            '--vi-cms-slider-slide-bg: #123\3B \7D body\7B color\3A red\7D \3C \2F style\3E \3C script\3E ;',
            $html,
        );
        self::assertStringNotContainsString('body{color:red}', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function testEmptyColorsAndUnsafeSlotIdsKeepTheDefaultBackground(): void
    {
        foreach ([['', 'slot'], [null, 'slot'], ['#fff', 'bad slot']] as [$color, $slot]) {
            $html = $this->slider([new SliderSlide('intro', 'Intro', 'h2', '', [], backgroundColor: $color)], slotId: $slot);
            self::assertStringNotContainsString('<style>', $html);
            self::assertStringNotContainsString('data-vi-cms-slider-slide=', $html);
            $this->assertClasses($html, 'vi-cms-slider-slide', 'bg-dark');
            $this->assertClasses($html, 'vi-cms-slider-slide__title', 'text-white');
        }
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

    public function testSlideWithoutBackgroundKeepsItsPositionAndControls(): void
    {
        $xpath = $this->xpath($this->slider([
            new SliderSlide('intro', 'Intro', 'h1', '<p>Welcome</p>', [], '/shop'),
            new SliderSlide('photo', 'Photo', 'h2', '', ['mobile' => $this->photo()]),
        ]));
        $items = '//*[@data-component="ViewsTheme:Carousel:Item"]';
        self::assertCount(2, $xpath->query($items));
        self::assertCount(1, $xpath->query($items . '[1]/div[contains(@class, "bg-dark")]//h1/a[@href="/shop" and .="Intro"]'));
        self::assertCount(1, $xpath->query($items . '[1]//p[.="Welcome"]'));
        self::assertCount(0, $xpath->query($items . '[1]//*[self::img or self::picture or contains(@class, "vi-cms-slider-slide__media")]'));
        self::assertCount(1, $xpath->query($items . '[2]//img[@loading="lazy" and not(@fetchpriority)]'));
        self::assertCount(2, $xpath->query('//button[@data-component="ViewsTheme:Carousel:Dot"]'));
        self::assertCount(2, $xpath->query('//button[@data-component="ViewsTheme:Carousel:Control"]'));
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
        $row = '//*[@id="vi-carousel-slot"]/div[contains(@class, "vi-carousel__navigation--inside")]';
        self::assertCount(2, $xpath->query($row . '//button[@data-component="ViewsTheme:Carousel:Dot"]'));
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
    private function slider(array $items, array $ratios = [], string $slotId = 'slot', mixed $maxHeight = []): string
    {
        $slot = new CmsSlotEntity();
        $slot->setId($slotId);
        $slot->setType('views-slider');
        $slot->setSlot('content');
        $slot->setTranslated(['config' => [
            'aspectRatio' => ['source' => 'static', 'value' => $ratios],
            'maxHeight' => ['source' => 'static', 'value' => $maxHeight],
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
