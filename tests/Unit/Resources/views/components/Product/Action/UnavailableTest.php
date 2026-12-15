<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\Action;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\DeliveryTime\DeliveryTimeEntity;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class UnavailableTest extends ComponentRenderTestCase
{
    public function testSoldOutCloseoutRendersNothing(): void
    {
        $html = $this->render($this->product(isCloseout: true, stock: 0, restockTime: 7));

        self::assertSame('', trim($html));
    }

    public function testNonCloseoutWithoutRestockRendersNothingLikeCore(): void
    {
        $html = $this->render($this->product(isCloseout: false, stock: 5, restockTime: null));

        self::assertSame('', trim($html));
    }

    public function testNonCloseoutRestockKeepsTheRestockHint(): void
    {
        $html = $this->render($this->product(isCloseout: false, stock: 0, restockTime: 7));

        self::assertStringContainsString('detail.deliveryTimeRestock', $html);
        self::assertStringContainsString('vi-product-action-unavailable', $html);
    }

    private function render(SalesChannelProductEntity $product): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Product:Action:Unavailable :product="product" />',
            ['product' => $product],
            [
                'ViewsTheme:Product:Action:Unavailable' => ['Product', 'Action', 'Unavailable'],
                'ViewsTheme:Alert' => ['Alert'],
            ],
        );
    }

    private function product(bool $isCloseout, int $stock, ?int $restockTime): SalesChannelProductEntity
    {
        $deliveryTime = new DeliveryTimeEntity();
        $deliveryTime->setUniqueIdentifier('delivery-time');

        $product = new SalesChannelProductEntity();
        $product->setId('product');
        $product->setIsCloseout($isCloseout);
        $product->setStock($stock);
        $product->setMinPurchase(1);
        $product->setRestockTime($restockTime);
        $product->setDeliveryTime($deliveryTime);

        return $product;
    }
}
