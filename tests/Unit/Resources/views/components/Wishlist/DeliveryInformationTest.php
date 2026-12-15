<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Wishlist;

use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\System\DeliveryTime\DeliveryTimeEntity;
use Twig\Environment;
use Twig\TwigFilter;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class DeliveryInformationTest extends ComponentRenderTestCase
{
    public function testAvailable(): void
    {
        $html = $this->render($this->product());

        self::assertStringContainsString('delivery-information delivery-available', $html);
        self::assertStringContainsString('delivery-status-indicator bg-success', $html);
        self::assertStringContainsString('wishlist.deliveryTimeAvailable', $html);
        self::assertStringContainsString('https://schema.org/InStock', $html);
    }

    public function testPreOrderNeedsStockAndDeliveryTime(): void
    {
        $product = $this->product();
        $product->setReleaseDate(new \DateTimeImmutable('+1 year'));
        $html = $this->render($product);

        self::assertStringContainsString('delivery-preorder', $html);
        self::assertStringContainsString('bg-warning', $html);
        self::assertStringContainsString('wishlist.deliveryShipping FORMATTED', $html);

        $product->setStock(0);
        self::assertStringNotContainsString('delivery-preorder', $this->render($product));
    }

    public function testSoldOutCloseout(): void
    {
        $product = $this->product();
        $product->setStock(0);
        $product->setIsCloseout(true);
        $html = $this->render($product);

        self::assertStringContainsString('delivery-soldout', $html);
        self::assertStringContainsString('bg-danger', $html);
        self::assertStringContainsString('wishlist.currentlyNotAvailable', $html);
    }

    public function testRestock(): void
    {
        $product = $this->product();
        $product->setStock(0);
        $product->setRestockTime(3);
        $html = $this->render($product);

        self::assertStringContainsString('delivery-restock', $html);
        self::assertStringContainsString('wishlist.deliveryTimeRestock', $html);
    }

    public function testInactiveProductHasNoStatusLikeCore(): void
    {
        $product = $this->product();
        $product->setActive(false);
        $html = $this->render($product);

        self::assertStringContainsString('product-wishlist-delivery-information', $html);
        self::assertStringNotContainsString('delivery-information delivery-', $html);
        self::assertStringNotContainsString('<p', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFilter(new TwigFilter('format_date', static fn (mixed $date, string $format = 'medium', ?string $locale = null): string => 'FORMATTED'));
        $twig->addGlobal('app', ['request' => ['locale' => 'en-GB']]);
    }

    private function product(): SalesChannelProductEntity
    {
        $deliveryTime = new DeliveryTimeEntity();
        $deliveryTime->setId('delivery-time');
        $deliveryTime->setTranslated(['name' => '1-3 days']);

        $product = new SalesChannelProductEntity();
        $product->setId('product');
        $product->setActive(true);
        $product->setStock(10);
        $product->setMinPurchase(1);
        $product->setIsCloseout(false);
        $product->setDeliveryTime($deliveryTime);

        return $product;
    }

    private function render(SalesChannelProductEntity $product): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Wishlist:DeliveryInformation :product="product" />',
            ['product' => $product],
            ['ViewsTheme:Wishlist:DeliveryInformation' => ['Wishlist', 'DeliveryInformation']],
        );
    }
}
