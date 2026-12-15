<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\Property\PropertyGroupCollection;
use Shopware\Core\Content\Property\PropertyGroupEntity;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Webflare\ViewsTheme\Resources\views\components\Product\Configurator;

final class ConfiguratorTest extends TestCase
{
    public function testProductPageSwitchesThroughTheDetailRoute(): void
    {
        $component = $this->mount(elementId: 'element-a', pageType: 'product_detail');

        self::assertSame('frontend.detail.switch?productId=parent-id', $component->switchUrl);
        self::assertNull($component->buyBoxElementId);
    }

    public function testBuyBoxWithoutElementSwitchesThroughTheDetailRoute(): void
    {
        $component = $this->mount(elementId: null, pageType: null);

        self::assertSame('frontend.detail.switch?productId=parent-id', $component->switchUrl);
        self::assertNull($component->buyBoxElementId);
    }

    public function testCmsBuyBoxOutsideTheProductPageSwitchesInPlace(): void
    {
        $component = $this->mount(elementId: 'element-a', pageType: 'landingpage');

        self::assertSame('frontend.cms.buybox.switch?productId=parent-id', $component->switchUrl);
        self::assertSame('element-a', $component->buyBoxElementId);
        self::assertSame('element-a', $component->configuratorId);
    }

    private function mount(?string $elementId, ?string $pageType): Configurator
    {
        $urlGenerator = $this->createMock(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturnCallback(
            static fn (string $name, array $parameters): string => $name . '?' . http_build_query($parameters),
        );

        $product = new SalesChannelProductEntity();
        $product->setId('variant-id');
        $product->setParentId('parent-id');
        $product->setOptionIds([]);

        $group = new PropertyGroupEntity();
        $group->setId('group-id');

        $component = new Configurator($urlGenerator);
        $component->product = $product;
        $component->configuratorSettings = new PropertyGroupCollection([$group]);
        $component->elementId = $elementId;
        $component->pageType = $pageType;
        $component->postMount([]);

        return $component;
    }
}
