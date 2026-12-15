<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\Price;

use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\PriceCollection;
use Shopware\Core\Checkout\Cart\Price\Struct\ListPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\RegulationPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class TieredTest extends ComponentRenderTestCase
{
    public function testTierListPriceHasNoScreenReaderLabelLikeCore(): void
    {
        $html = $this->render([$this->price(100.0, 150.0), $this->price(80.0, 150.0)]);

        self::assertStringContainsString('150.00', $html);
        self::assertStringContainsString('detail.listPricePercentage', $html);
        self::assertStringNotContainsString('listing.regularPriceLabel', $html);
        self::assertStringNotContainsString('listing.listPriceLabel', $html);
    }

    public function testSinglePriceTemplateKeepsTheScreenReaderLabels(): void
    {
        $template = (string) file_get_contents(\dirname(__DIR__, 7) . '/src/Resources/views/components/Product/Price.html.twig');

        self::assertStringContainsString('listing.listPriceLabel', $template);
        self::assertStringContainsString('listing.regularPriceLabel', $template);
    }

    public function testTierRegulationPriceKeepsItsOwnText(): void
    {
        $html = $this->render([$this->price(70.0, 100.0, 85.0)]);

        self::assertStringContainsString('general.listPricePreviously', $html);
        self::assertStringNotContainsString('listing.regularPriceLabel', $html);
    }

    /**
     * @param list<CalculatedPrice> $prices
     */
    private function render(array $prices): string
    {
        $product = new SalesChannelProductEntity();
        $product->setId('product');
        $product->setCalculatedPrice($prices[0]);
        $product->setCalculatedPrices(new PriceCollection($prices));

        return $this->renderComponent(
            '<twig:ViewsTheme:Product:Price:Tiered :product="product" :prices="prices" />',
            ['product' => $product, 'prices' => $product->getCalculatedPrices()],
            [
                'ViewsTheme:Product:Price:Tiered' => ['Product', 'Price', 'Tiered'],
                'ViewsTheme:Product:Price:Affix' => ['Product', 'Price', 'Affix'],
            ],
        );
    }

    private function price(float $unitPrice, ?float $listPrice = null, ?float $regulationPrice = null): CalculatedPrice
    {
        return new CalculatedPrice(
            $unitPrice,
            $unitPrice,
            new CalculatedTaxCollection(),
            new TaxRuleCollection(),
            listPrice: $listPrice !== null ? ListPrice::createFromUnitPrice($unitPrice, $listPrice) : null,
            regulationPrice: $regulationPrice !== null ? new RegulationPrice($regulationPrice, $regulationPrice - $unitPrice, round(($regulationPrice - $unitPrice) / $regulationPrice * 100, 2)) : null,
        );
    }
}
