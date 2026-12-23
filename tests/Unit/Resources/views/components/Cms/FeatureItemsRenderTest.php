<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use DOMDocument;
use DOMXPath;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotCollection;
use Shopware\Core\Content\Cms\Aggregate\CmsSlot\CmsSlotEntity;
use Twig\Environment;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Cms\FeatureItems;
use Webflare\ViewsTheme\Struct\FeatureItem;
use Webflare\ViewsTheme\Struct\FeatureItemsStruct;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\MediaRenderTestCase;

final class FeatureItemsRenderTest extends MediaRenderTestCase
{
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
        $this->assertClasses($html, 'vi-cms-feature-items__media', 'vi-media', 'img-fluid');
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

    public function testTitlesAreEscapedAndDescriptionsRetainOnlyAllowedFormatting(): void
    {
        $html = $this->featureItems([
            new FeatureItem(
                '<i>Title</i>',
                '<p class="bad" style="color:red">A <strong>feature</strong></p><img src="bad">',
                null,
            ),
        ], title: '<b>Section</b>');

        self::assertStringContainsString('&lt;b&gt;Section&lt;/b&gt;', $html);
        self::assertStringContainsString('&lt;i&gt;Title&lt;/i&gt;', $html);
        self::assertStringContainsString('<p>A <strong>feature</strong></p>', $html);
        self::assertStringNotContainsString('<img', $html);
        self::assertStringNotContainsString(' style=', $html);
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
                'ViewsTheme:Media' => ['Media'],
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
