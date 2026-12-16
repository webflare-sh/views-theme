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
    public function testProductWithGuaranteeRendersInlineToggle(): void
    {
        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :product="product" />',
            ['product' => $this->guaranteedProduct()],
        );

        self::assertStringContainsString('vi-product-garan-label', $html);
        self::assertStringContainsString('class="garan-nested"', $html);
        self::assertStringContainsString('>3<', $html);
        self::assertStringContainsString('detail.garanLabelShowLink', $html);
        self::assertStringContainsString('detail.garanLabelHideLink', $html);
        self::assertStringContainsString('aria-expanded="false"', $html);
        self::assertMatchesRegularExpression('/aria-controls="(vi-garan-label-[^"]+-full)"/', $html);
        self::assertStringContainsString('class="garan-full"', $html);
        self::assertStringContainsString('>Acme<', $html);
        self::assertStringContainsString('>M-1<', $html);
        self::assertStringContainsString('href="/your-europe/language-1"', $html);
        self::assertStringContainsString('detail.garanLabelYourEuropeLink', $html);
        self::assertStringContainsString('detail.garanTermsLink', $html);
        self::assertStringContainsString('https://example.test/terms', $html);
        self::assertStringContainsString('&quot;inline&quot;', $html);
        self::assertStringNotContainsString('data-component="ViewsTheme:Modal"', $html);
        self::assertStringNotContainsString('frontend.product.garan-label', $html);
        self::assertMatchesRegularExpression('/id="vi-garan-label-[^"]+-full"[^>]*hidden/', $html);
    }

    public function testProductWithGuaranteeRendersFullLabelWithoutYourEuropeLinkWhenRouteIsMissing(): void
    {
        $product = $this->guaranteedProduct();
        $product->id = 'no-route';

        $html = $this->render(
            '<twig:ViewsTheme:Product:GaranLabel :product="product" />',
            ['product' => $product],
        );

        self::assertStringContainsString('class="garan-full"', $html);
        self::assertStringContainsString('detail.garanLabelShowLink', $html);
        self::assertStringNotContainsString('/your-europe/', $html);
        self::assertStringNotContainsString('detail.garanLabelYourEuropeLink', $html);
        self::assertStringNotContainsString('data-component="ViewsTheme:Modal"', $html);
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
        self::assertStringNotContainsString('aria-label="true"', $html);
        self::assertStringNotContainsString('&amp;quot;', $html);
        self::assertStringNotContainsString('detail.garanLabelShowLink', $html);
        self::assertStringContainsString('frontend.product.garan-label', $html);
        self::assertStringContainsString('&#x2F;product-1', $html);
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
        self::assertStringContainsString('frontend.product.garan-label', $html);
        self::assertStringContainsString('product-from-order', $html);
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

    public function testProductLineItemPrintsGuaranteeLabel(): void
    {
        $lineItem = new LineItem('line-1', LineItem::PRODUCT_LINE_ITEM_TYPE, 'product-1', 1);
        $lineItem->setLabel('Widget');
        $lineItem->setRemovable(false);
        $lineItem->setPayload([
            'garanLabel' => [
                'guaranteeMonths' => 36,
                'brand' => 'Acme',
                'modelIdentifier' => 'M-1',
            ],
        ]);

        $html = $this->renderLineItem($lineItem);

        self::assertStringContainsString('vi-product-garan-label', $html);
        self::assertStringContainsString('>3<', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Modal:Open"', $html);
        self::assertStringContainsString('frontend.product.garan-label', $html);
        self::assertStringContainsString('&#x2F;product-1', $html);
    }

    public function testProductLineItemWithoutGuaranteePrintsNoLabel(): void
    {
        $lineItem = new LineItem('line-1', LineItem::PRODUCT_LINE_ITEM_TYPE, 'product-1', 1);
        $lineItem->setLabel('Widget');
        $lineItem->setRemovable(false);
        $lineItem->setPayload(['productNumber' => 'SW10001']);

        $html = $this->renderLineItem($lineItem);

        self::assertStringContainsString('Widget', $html);
        self::assertStringNotContainsString('vi-product-garan-label', $html);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $context = new \stdClass();
        $context->context = new \stdClass();
        $context->languageId = 'language-1';
        $twig->addGlobal('context', $context);

        $twig->addFilter(new TwigFilter('sw_garan_label_link', static fn (?string $languageId): string => '/your-europe/' . $languageId));
        $twig->addFunction(new TwigFunction('seoUrl', static fn (string $route, array $params = []): string => '/' . $route . '/' . ($params['productId'] ?? '')));
        $twig->addFunction(new TwigFunction('path', static fn (string $route, array $params = []): string => '/' . $route));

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
            'ViewsTheme:Button' => ['Button'],
            'ViewsTheme:Modal' => ['Modal'],
            'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
            'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
            'ViewsTheme:Backdrop' => ['Backdrop'],
            'ViewsTheme:Close' => ['Close'],
        ], [
            '@Framework/garan/nested-label.svg.twig' => '<svg class="garan-nested"><tspan>{{ guarantee }}</tspan></svg>',
            '@Framework/garan/label.svg.twig' => '<svg class="garan-full"><tspan>{{ manufacturer }}</tspan><tspan>{{ productNumber }}</tspan><tspan>{{ guarantee }}</tspan></svg>',
        ]);
    }

    private function renderLineItem(LineItem $lineItem): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:LineItem:Product :lineItem="lineItem" :showPrice="false" />',
            ['lineItem' => $lineItem],
            [
                'ViewsTheme:LineItem:Product' => ['LineItem', 'Product'],
                'ViewsTheme:LineItem:Content' => ['LineItem', 'Content'],
                'ViewsTheme:LineItem:Header' => ['LineItem', 'Header'],
                'ViewsTheme:LineItem:Footer' => ['LineItem', 'Footer'],
                'ViewsTheme:LineItem:Quantity' => ['LineItem', 'Quantity'],
                'ViewsTheme:LineItem:Price' => ['LineItem', 'Price'],
                'ViewsTheme:Product:Cover' => 'cover-stub.html.twig',
                'ViewsTheme:Product:Name' => ['Product', 'Name'],
                'ViewsTheme:Product:GaranLabel' => ['Product', 'GaranLabel'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Modal' => ['Modal'],
                'ViewsTheme:Modal:Panel' => ['Modal', 'Panel'],
                'ViewsTheme:Modal:Header' => ['Modal', 'Header'],
                'ViewsTheme:Backdrop' => ['Backdrop'],
                'ViewsTheme:Close' => ['Close'],
            ],
            [
                'cover-stub.html.twig' => '<div class="cover-stub"></div>',
                '@Framework/garan/nested-label.svg.twig' => '<svg class="garan-nested"><tspan>{{ guarantee }}</tspan></svg>',
                '@Framework/garan/label.svg.twig' => '<svg class="garan-full"><tspan>{{ manufacturer }}</tspan><tspan>{{ productNumber }}</tspan><tspan>{{ guarantee }}</tspan></svg>',
            ],
        );
    }

    private function guaranteedProduct(): \stdClass
    {
        $translated = new \stdClass();
        $translated->name = 'Acme';

        $manufacturer = new \stdClass();
        $manufacturer->name = 'Acme';
        $manufacturer->translated = $translated;

        $product = new \stdClass();
        $product->id = 'product-1';
        $product->guaranteeConfirmed = true;
        $product->guaranteeMonths = 36;
        $product->manufacturerNumber = 'M-1';
        $product->manufacturer = $manufacturer;
        $product->guaranteeTermsUrl = 'https://example.test/terms';

        return $product;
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
