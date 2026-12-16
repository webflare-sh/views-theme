<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Content\Product\Aggregate\ProductManufacturer\ProductManufacturerEntity;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class GaranLabelTest extends ComponentRenderTestCase
{
    public function testProductWithGuaranteeRendersLabelTermAndModalTrigger(): void
    {
        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :product="product" />',
            ['product' => $this->product(confirmed: true, months: 36)],
        );

        self::assertStringContainsString('vi-product-garan-label', $html);
        self::assertStringContainsString('>3<', $html);
        self::assertStringContainsString('detail.garanLabelShowLink', $html);
        self::assertStringContainsString('detail.garanLabelTitle', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal:Open"', $html);
        self::assertStringContainsString('aria-haspopup="dialog"', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal"', $html);
        self::assertStringContainsString('frontend.product.garan-label\\/product-1', $html);
    }

    public function testProductWithGuaranteeRendersNothingWhenRouteIsMissing(): void
    {
        $product = $this->product(confirmed: true, months: 36);
        $product->setId('no-route');

        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :product="product" />',
            ['product' => $product],
        );

        self::assertSame('', trim($html));
    }

    public function testProductWithoutGuaranteeRendersNothing(): void
    {
        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :product="product" />',
            ['product' => $this->product(confirmed: false, months: 36)],
        );

        self::assertSame('', trim($html));
    }

    public function testLineItemWithGuaranteeRendersLabelTermAndModalTrigger(): void
    {
        $lineItem = new LineItem('line-1', LineItem::PRODUCT_LINE_ITEM_TYPE, 'product-1', 1);
        $lineItem->setPayload([
            'garanLabel' => [
                'guaranteeMonths' => 36,
                'brand' => 'Acme',
                'modelIdentifier' => 'M-1',
            ],
        ]);

        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :lineItem="lineItem" />',
            ['lineItem' => $lineItem],
        );

        self::assertStringContainsString('vi-product-garan-label', $html);
        self::assertStringContainsString('>3<', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal:Open"', $html);
        self::assertStringContainsString('aria-haspopup="dialog"', $html);
        self::assertStringContainsString('detail.garanLabelTitle', $html);
        self::assertStringNotContainsString('detail.garanLabelShowLink', $html);
        self::assertStringContainsString('frontend.product.garan-label\\/product-1', $html);
    }

    public function testLineItemWithoutGuaranteeRendersNothing(): void
    {
        $lineItem = new LineItem('line-1', LineItem::PRODUCT_LINE_ITEM_TYPE, 'product-1', 1);
        $lineItem->setPayload(['productNumber' => 'SW10001']);

        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :lineItem="lineItem" />',
            ['lineItem' => $lineItem],
        );

        self::assertSame('', trim($html));
    }

    public function testOrderLineItemUsesStoredLabelAndProductId(): void
    {
        $lineItem = new OrderLineItemEntity();
        $lineItem->setId('order-line-1');
        $lineItem->setType(LineItem::PRODUCT_LINE_ITEM_TYPE);
        $lineItem->setReferencedId('referenced-1');
        $lineItem->setProductId('product-from-order');
        $lineItem->setPayload([
            'garanLabel' => [
                'guaranteeMonths' => 36,
                'brand' => 'Acme',
                'modelIdentifier' => 'M-1',
            ],
        ]);

        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :lineItem="lineItem" displayMode="order" />',
            ['lineItem' => $lineItem],
        );

        self::assertStringContainsString('>3<', $html);
        self::assertStringContainsString('frontend.product.garan-label\\/product-from-order', $html);
        self::assertStringNotContainsString('referenced-1', $html);
    }

    public function testOrderLineItemWithoutStoredLabelRendersNothing(): void
    {
        $lineItem = new OrderLineItemEntity();
        $lineItem->setId('order-line-1');
        $lineItem->setType(LineItem::PRODUCT_LINE_ITEM_TYPE);
        $lineItem->setReferencedId('order-lookup');
        $lineItem->setProductId('order-lookup');
        $lineItem->setPayload(['productNumber' => 'SW10001']);

        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :lineItem="lineItem" displayMode="order" />',
            ['lineItem' => $lineItem],
        );

        self::assertSame('', trim($html));
        self::assertStringNotContainsString('nested-from-lookup', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $context = new \stdClass();
        $context->context = new \stdClass();
        $twig->addGlobal('context', $context);

        $twig->addFilter(new TwigFilter('sw_garan_label_duration', static function (?int $months): ?string {
            if ($months === null || $months <= 24 || $months % 6 !== 0) {
                return null;
            }

            $years = intdiv($months, 12);

            return $months % 12 === 0 ? (string) $years : $years . ',5';
        }));
        $twig->addFilter(new TwigFilter('sw_garan_label_nested', static function (?string $productId): ?string {
            return $productId === 'order-lookup' ? '<svg class="nested-from-lookup"></svg>' : null;
        }));
        $twig->addFunction(new TwigFunction('vi_path', static function (string $route, array $params = []): ?string {
            $productId = $params['productId'] ?? '';
            if ($productId === 'no-route') {
                return null;
            }

            return '/' . $route . '/' . $productId;
        }));
    }

    /**
     * @param array<string, mixed> $context
     */
    private function render(string $template, array $context): string
    {
        return $this->renderComponent($template, $context, [
            'ViewsTheme:Product:GaranLabel' => ['Product', 'GaranLabel'],
            'ViewsTheme:Product:GaranLabel:Body' => ['Product', 'GaranLabel', 'Body'],
            'ViewsTheme:Button' => ['Button'],
            'ViewsTheme:Modal' => ['Modal'],
            'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
            'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
            'ViewsTheme:Backdrop' => ['Backdrop'],
            'ViewsTheme:Close' => ['Close'],
        ], [
            '@Framework/garan/nested-label.svg.twig' => '<svg class="garan-nested"><tspan>{{ guarantee }}</tspan></svg>',
        ]);
    }

    private function product(bool $confirmed, int $months): SalesChannelProductEntity
    {
        $manufacturer = new ProductManufacturerEntity();
        $manufacturer->setId('manufacturer-1');
        $manufacturer->setName('Acme');
        $manufacturer->setTranslated(['name' => 'Acme']);

        $product = new SalesChannelProductEntity();
        $product->setId('product-1');
        $product->setGuaranteeConfirmed($confirmed);
        $product->setGuaranteeMonths($months);
        $product->setManufacturerNumber('M-1');
        $product->setManufacturer($manufacturer);

        return $product;
    }
}
