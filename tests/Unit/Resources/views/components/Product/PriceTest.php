<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product;

use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\ListPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\PriceCollection;
use Shopware\Core\Checkout\Cart\Price\Struct\RegulationPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Content\Seo\SeoUrlPlaceholderHandlerInterface;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Product\Box\Footer;
use Webflare\ViewsTheme\Resources\views\components\Product\Price;
use Webflare\ViewsTheme\Resources\views\components\Product\Prices;
use Webflare\ViewsTheme\Service\ProductDetailUrlBuilder;
use Webflare\ViewsTheme\Service\ProductPriceResolver;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;

final class PriceTest extends ComponentRenderTestCase
{
    public function testBoxFooterKeepsPricesWithoutSavings(): void
    {
        $template = '<twig:ViewsTheme:Product:Box:Footer :product="product" href="/" :showActions="false" :priceShowTaxNote="false" />';
        $list = $this->renderPrice($template);
        $regulated = $this->renderPrice($template, new RegulationPrice(90, 15, 16.67));

        self::assertStringContainsString('75.00', $list);
        self::assertStringContainsString('100.00', $list);
        self::assertStringContainsString('general.listPricePreviously', $regulated);
        self::assertStringNotContainsString('detail.listPricePercentage', $list);
        self::assertStringNotContainsString('detail.listPricePercentage', $regulated);
    }

    public function testProductDetailPricesKeepSavings(): void
    {
        $template = '<twig:ViewsTheme:Product:Prices :product="product" :showTaxNote="false" />';

        self::assertStringContainsString('detail.listPricePercentage', $this->renderPrice($template));
        self::assertStringContainsString('detail.listPricePercentage', $this->renderPrice($template, new RegulationPrice(90, 15, 16.67)));
    }

    private function renderPrice(string $template, ?RegulationPrice $regulation = null): string
    {
        $product = new SalesChannelProductEntity();
        $product->setCalculatedPrices(new PriceCollection());
        $product->setCalculatedPrice(new CalculatedPrice(
            75,
            75,
            new CalculatedTaxCollection(),
            new TaxRuleCollection(),
            listPrice: ListPrice::createFromUnitPrice(75, 100),
            regulationPrice: $regulation,
        ));

        return $this->renderComponent(
            $template,
            ['product' => $product],
            [
                'ViewsTheme:Product:Price:Affix' => ['Product', 'Price', 'Affix'],
                'ViewsTheme:Product:PurchaseUnit' => ['Product', 'PurchaseUnit'],
            ],
            classComponents: [
                'ViewsTheme:Product:Box:Footer' => [
                    'class' => Footer::class,
                    'factory' => fn () => new Footer(
                        new ProductDetailUrlBuilder($this->createStub(SeoUrlPlaceholderHandlerInterface::class), new RequestStack()),
                        $this->createStub(SystemConfigService::class),
                        new SalesChannelContextAccessor(new RequestStack()),
                    ),
                    'template' => ['Product', 'Box', 'Footer'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Product:Prices' => [
                    'class' => Prices::class,
                    'factory' => static fn () => new Prices(),
                    'template' => ['Product', 'Prices'],
                ],
                'ViewsTheme:Product:Price' => [
                    'class' => Price::class,
                    'factory' => static fn () => new Price(new ProductPriceResolver()),
                    'template' => ['Product', 'Price'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }
}
