<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Cms;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Product\ProductCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Webflare\ViewsTheme\Resources\views\components\Cms\ProductGroupsTab;
use Webflare\ViewsTheme\Struct\ProductGroupsTabItem;

final class ProductGroupsTabTest extends TestCase
{
    public function testBuildsTabsSkipsEmptyAndGeneratesCategoryUrlOnlyWhenEnabled(): void
    {
        $seoHandler = $this->createMock(SeoUrlPlaceholderHandlerInterface::class);
        $seoHandler->expects(self::once())
            ->method('generate')
            ->with('frontend.navigation.page', ['navigationId' => 'cat-1'])
            ->willReturn('/hpl/');

        $component = new ProductGroupsTab($seoHandler);
        $component->title = '  Unsere Produkte  ';
        $component->slotId = 'slot-1';
        $component->groups = [
            new ProductGroupsTabItem('empty', 'Empty', ProductGroupsTabItem::SOURCE_PRODUCT_STREAM, $this->products()),
            new ProductGroupsTabItem('g1', 'Bestseller', ProductGroupsTabItem::SOURCE_PRODUCT_STREAM, $this->products('p1', 'p2')),
            new ProductGroupsTabItem('g2', 'HPL', ProductGroupsTabItem::SOURCE_CATEGORY, $this->products('p3'), 'cat-1', true),
            new ProductGroupsTabItem('g3', 'Furnier', ProductGroupsTabItem::SOURCE_CATEGORY, $this->products('p4'), 'cat-2', false),
        ];
        $component->postMount([]);

        self::assertTrue($component->visible);
        self::assertSame('Unsere Produkte', $component->title);
        self::assertCount(3, $component->tabs);
        self::assertSame('product-groups-tab-slot-1-g1-0', $component->activeTabId);

        self::assertSame('Bestseller', $component->tabs[0]->name);
        self::assertNull($component->tabs[0]->categoryId);
        self::assertNull($component->tabs[0]->categoryUrl);

        self::assertSame('HPL', $component->tabs[1]->name);
        self::assertSame('cat-1', $component->tabs[1]->categoryId);
        self::assertSame('/hpl/', $component->tabs[1]->categoryUrl);
        self::assertSame('product-groups-tab-slot-1-g2-1', $component->tabs[1]->tabId);
        self::assertSame('product-groups-tab-slot-1-g2-1-pane', $component->tabs[1]->panelId);

        self::assertSame('Furnier', $component->tabs[2]->name);
        self::assertSame('cat-2', $component->tabs[2]->categoryId);
        self::assertNull($component->tabs[2]->categoryUrl);
    }

    public function testInvisibleWhenNoNonEmptyGroups(): void
    {
        $seoHandler = $this->createMock(SeoUrlPlaceholderHandlerInterface::class);
        $seoHandler->expects(self::never())->method('generate');

        foreach ([null, [], [new ProductGroupsTabItem('g1', 'Empty', ProductGroupsTabItem::SOURCE_PRODUCT_STREAM, $this->products())]] as $input) {
            $component = new ProductGroupsTab($seoHandler);
            $component->title = '   ';
            $component->groups = $input;
            $component->postMount([]);

            self::assertFalse($component->visible);
            self::assertNull($component->title);
            self::assertSame([], $component->tabs);
            self::assertNull($component->activeTabId);
        }
    }

    private function products(string ...$ids): ProductCollection
    {
        $collection = new ProductCollection();
        foreach ($ids as $id) {
            $product = new SalesChannelProductEntity();
            $product->setId($id);
            $collection->add($product);
        }

        return $collection;
    }
}
