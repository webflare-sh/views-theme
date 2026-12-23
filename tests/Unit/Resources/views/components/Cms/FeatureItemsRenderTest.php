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
use Webflare\ViewsTheme\Resources\views\components\Cms\FeatureItems;
use Webflare\ViewsTheme\Struct\FeatureItem;
use Webflare\ViewsTheme\Struct\FeatureItemsStruct;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\MediaRenderTestCase;

final class FeatureItemsRenderTest extends MediaRenderTestCase
{
    private const ITEM_COMPONENTS = [
        'ViewsTheme:Cms:FeatureItems:Item' => ['Cms', 'FeatureItems', 'Item'],
        'ViewsTheme:Media' => ['Media'],
    ];

    public function testPostMountFiltersBlankItemsAndNormalizesRemainingFieldsInOrder(): void
    {
        $image = $this->image();
        $missingUrl = new MediaEntity();
        $component = new FeatureItems();
        $component->items = [
            new FeatureItem(" \t\n"),
            new FeatureItem(' First ', '<p>&nbsp;<br></p>', $missingUrl),
            new FeatureItem('', '<p>&nbsp;</p>'),
            new FeatureItem('', '<p>&#160;<br></p>'),
            new FeatureItem(' ', '<p><strong>0</strong></p>'),
            new FeatureItem('', '', $missingUrl),
            new FeatureItem('', '<p><br></p>', $image),
        ];

        $component->postMount([]);

        self::assertEquals([
            new FeatureItem('First'),
            new FeatureItem('', '<p><strong>0</strong></p>'),
            new FeatureItem('', '', $image),
        ], $component->items);
    }

    public function testItemRendersResponsiveMediaAndAcceptsSlotAttributes(): void
    {
        $html = $this->renderComponent(
            <<<'TWIG'
            <twig:ViewsTheme:Cms:FeatureItems:Item
                title="First"
                :description="description"
                :media="image"
                :sizes="{ default: '240px' }"
                media:loading="eager"
                title:class="text-uppercase"
                description:id="details"
            />
            TWIG,
            ['image' => $this->image(), 'description' => '<p>Details</p><script>alert(1)</script>'],
            self::ITEM_COMPONENTS,
        );

        self::assertStringContainsString('role="listitem"', $html);
        $this->assertClasses($html, 'vi-cms-feature-item', 'd-flex', 'flex-column');
        $this->assertClasses($html, 'vi-cms-feature-item__media', 'vi-media', 'img-fluid');
        self::assertStringContainsString('sizes="240px"', $html);
        self::assertStringContainsString('loading="eager"', $html);
        $this->assertClasses($html, 'vi-cms-feature-item__title', 'text-uppercase');
        self::assertStringContainsString('>First</h3>', $html);
        self::assertStringContainsString('id="details"', $html);
        self::assertStringContainsString('<p>Details</p>', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testItemBlocksCanReplaceOrHideIndividualFields(): void
    {
        $html = $this->renderComponent(
            <<<'TWIG'
            <twig:ViewsTheme:Cms:FeatureItems:Item title="First" description="Details" :media="image">
                <twig:block name="media"></twig:block>
                <twig:block name="title"><h4>{{ title }}</h4></twig:block>
                <twig:block name="description"><p>{{ description }}</p></twig:block>
            </twig:ViewsTheme:Cms:FeatureItems:Item>
            TWIG,
            ['image' => $this->image()],
            self::ITEM_COMPONENTS,
        );

        self::assertStringNotContainsString('<img', $html);
        self::assertStringContainsString('<h4>First</h4>', $html);
        self::assertStringContainsString('<p>Details</p>', $html);
    }

    public function testBridgesRenderOnlyPopulatedItemsInOrderInACustomGrid(): void
    {
        $html = $this->featureItems([
            new FeatureItem('First', '', null),
            new FeatureItem('', '<p>&nbsp;<br></p>', null),
            new FeatureItem('', '<p>Second</p>', null),
            new FeatureItem('', '', $this->image()),
            new FeatureItem('Fourth', '<p>Details</p>', $this->image()),
        ], sidebar: true);

        self::assertStringContainsString('data-cms-element-id="slot"', $html);
        $this->assertClasses($html, 'vi-cms-element', 'g-col-md-12', 'g-col-lg-1');
        $this->assertClasses($html, 'vi-cms-feature-items__items', 'vi-grid', 'd-grid', 'gap-4');
        $this->assertClasses($html, 'vi-cms-feature-items__item', 'vi-cms-feature-item');
        self::assertStringNotContainsString('<h2', $html);
        self::assertStringNotContainsString('data-component=', $html);
        self::assertStringNotContainsString(' style=', $html);

        $document = new DOMDocument();
        $document->loadHTML($html, \LIBXML_NOERROR);
        $xpath = new DOMXPath($document);
        $list = '//div[@role="list"]';
        self::assertCount(0, $xpath->query($list . '[contains(@class, "grid-columns-")]'));
        $item = $list . '/div[@role="listitem"]';
        self::assertCount(4, $xpath->query($item));
        self::assertCount(1, $xpath->query($item . '[1][count(*) = 1]/h3[.="First"]'));
        self::assertCount(1, $xpath->query($item . '[2][count(*) = 1]/div/p[.="Second"]'));
        self::assertCount(1, $xpath->query($item . '[3][count(*) = 1]/img[@alt="Flowers" and @loading="lazy"]'));
        self::assertCount(1, $xpath->query($item . '[4][img and h3="Fourth" and div/p="Details"]'));
    }

    public function testTitlesAreEscapedAndDescriptionsAreSanitized(): void
    {
        $html = $this->featureItems([
            new FeatureItem(
                '<i>Title</i>',
                '<p>A <strong>feature</strong></p><script>alert(1)</script>',
                null,
            ),
        ], title: '<b>Section</b>');

        self::assertStringContainsString('&lt;b&gt;Section&lt;/b&gt;', $html);
        self::assertStringContainsString('&lt;i&gt;Title&lt;/i&gt;', $html);
        self::assertStringContainsString('<p>A <strong>feature</strong></p>', $html);
        self::assertStringNotContainsString('<script', $html);
    }

    public function testEmptyItemsSuppressHeadingStyleAndBothCmsWrappers(): void
    {
        $unavailable = $this->image();
        $unavailable->setUrl(' ');
        self::assertSame('', trim($this->featureItems([], title: 'Heading', width: '240')));
        self::assertSame('', trim($this->featureItems([
            new FeatureItem('  ', '<p>&nbsp;<br></p>', null),
            new FeatureItem('', '<img src="bad">', null),
            new FeatureItem('', '', $unavailable),
        ], title: 'Heading', width: '240')));
    }

    public function testMinimumWidthRequiresAValidValueAndMatchingSlot(): void
    {
        $items = [new FeatureItem('First', '', null)];
        foreach (['240' => '240px', '240px' => '240px', ' 12.5REM ' => '12.5rem', '8em' => '8em', '20vw' => '20vw'] as $value => $width) {
            $html = $this->featureItems($items, width: (string) $value, slotId: 'other-slot');
            self::assertStringContainsString('[data-cms-element-id="other-slot"] { --vi-feature-items-item-w: ' . $width . '; }', $html);
            self::assertStringNotContainsString(' style=', $html);
        }

        foreach (['', '0px', '240px; color:red', '100%', '</style>'] as $invalid) {
            self::assertStringNotContainsString('<style>', $this->featureItems($items, width: $invalid));
        }
        self::assertStringNotContainsString('<style>', $this->featureItems($items, width: '240px', slotId: 'bad slot'));
    }

    protected function extendEnvironment(Environment $twig): void
    {
        parent::extendEnvironment($twig);
        $twig->addFunction(new TwigFunction('asset', static fn (string $path): string => $path));
    }

    /** @param list<FeatureItem> $items */
    private function featureItems(
        array $items,
        string $title = '',
        string $width = '',
        string $slotId = 'slot',
        bool $sidebar = false,
    ): string {
        $slot = new CmsSlotEntity();
        $slot->setId($slotId);
        $slot->setType('views-feature-items');
        $slot->setSlot('content');
        $slot->setTranslated(['config' => [
            'title' => ['source' => 'static', 'value' => $title],
            'elMinWidth' => ['source' => 'static', 'value' => $width],
        ]]);
        $slot->setData(new FeatureItemsStruct($items));

        return $this->renderComponent(
            <<<'TWIG'
            <twig:ViewsTheme:Cms:Block :block="block">
                {% include '@Storefront/storefront/block/cms-block-views-feature-items.html.twig' %}
            </twig:ViewsTheme:Cms:Block>
            TWIG,
            ['block' => [
                'type' => $slot->getType(),
                'slots' => new CmsSlotCollection([$slot]),
                'sectionPosition' => $sidebar ? 'sidebar' : 'main',
            ]],
            [
                'ViewsTheme:Cms:Block' => ['Cms', 'Block'],
                'ViewsTheme:Cms:Element' => ['Cms', 'Element'],
                'ViewsTheme:Grid' => ['Grid'],
                ...self::ITEM_COMPONENTS,
            ],
            classComponents: ['ViewsTheme:Cms:FeatureItems' => [
                'class' => FeatureItems::class,
                'factory' => static fn () => new FeatureItems(),
                'template' => ['Cms', 'FeatureItems'],
                'post_mount' => ['postMount'],
            ]],
        );
    }
}
