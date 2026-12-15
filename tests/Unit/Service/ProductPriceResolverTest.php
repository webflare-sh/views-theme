<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\ListPrice;
use Shopware\Core\Checkout\Cart\Price\Struct\PriceCollection;
use Shopware\Core\Checkout\Cart\Price\Struct\RegulationPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Product\DataAbstractionLayer\CheapestPrice\CalculatedCheapestPrice;
use Shopware\Core\Content\Product\DataAbstractionLayer\VariantListingConfig;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Webflare\ViewsTheme\Service\ProductPriceResolver;

final class ProductPriceResolverTest extends TestCase
{
    public function testDisplayParentShowsFromWhenCheapestHasRangeEvenIfBaseEqualsCheapest(): void
    {
        $product = $this->product(
            base: $this->price(28.50, 35.00),
            calculatedPrices: [$this->price(28.50, 35.00)],
            cheapest: $this->cheapestPrice(28.50, hasRange: true, listPrice: 35.00),
            displayParent: true,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertSame(28.50, $data->price->getUnitPrice());
        self::assertTrue($data->displayFromVariants);
        self::assertTrue($data->showFromPrefix);
        self::assertFalse($data->showDiscountBadge);
        self::assertNull($data->discountPercent);
    }

    public function testDisplayParentUsesCheapestPriceEvenWhenParentHasRulePrice(): void
    {
        $product = $this->product(
            base: $this->price(16.00),
            calculatedPrices: [$this->price(15.40)],
            cheapest: $this->cheapestPrice(15.20, hasRange: true),
            displayParent: true,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertSame(15.20, $data->price->getUnitPrice());
        self::assertTrue($data->displayFromVariants);
        self::assertTrue($data->showFromPrefix);
    }

    public function testDisplayParentDoesNotShowFromWhenAllVariantsMatchActiveRulePrice(): void
    {
        $product = $this->product(
            base: $this->price(20.00),
            calculatedPrices: [$this->price(15.00, 20.00)],
            cheapest: $this->cheapestPrice(15.00, hasRange: false, listPrice: 20.00),
            displayParent: true,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertSame(15.00, $data->price->getUnitPrice());
        self::assertFalse($data->displayFromVariants);
        self::assertFalse($data->showFromPrefix);
        self::assertTrue($data->hasListPrice);
        self::assertTrue($data->showDiscountBadge);
        self::assertSame(25.0, $data->discountPercent);
    }

    public function testDisplayParentShowsFromWhenParentPriceDiffersFromCheapestWithoutRange(): void
    {
        $product = $this->product(
            base: $this->price(25.00),
            calculatedPrices: [],
            cheapest: $this->cheapestPrice(20.00, hasRange: false),
            displayParent: true,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertSame(20.00, $data->price->getUnitPrice());
        self::assertTrue($data->displayFromVariants);
        self::assertTrue($data->showFromPrefix);
        self::assertFalse($data->showDiscountBadge);
    }

    public function testTieredPricesUseLastPriceAndShowFromPrefix(): void
    {
        $product = $this->product(
            base: $this->price(20.00, 25.00),
            calculatedPrices: [$this->price(18.00), $this->price(14.00, 20.00)],
            cheapest: $this->cheapestPrice(14.00, hasRange: true),
            displayParent: false,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertSame(14.00, $data->price->getUnitPrice());
        self::assertFalse($data->displayFromVariants);
        self::assertTrue($data->showFromPrefix);
        self::assertFalse($data->hasListPrice);
        self::assertNull($data->listPricePercentage);
        self::assertFalse($data->displaySalePrice);
        self::assertFalse($data->showDiscountBadge);
    }

    public function testSinglePriceWithListPriceExposesSavingPercentage(): void
    {
        $product = $this->product(
            base: $this->price(75.00, 100.00),
            calculatedPrices: [],
            cheapest: $this->cheapestPrice(75.00, hasRange: false, listPrice: 100.00),
            displayParent: false,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertTrue($data->hasListPrice);
        self::assertSame(25.0, $data->listPricePercentage);
        self::assertNull($data->regulationPricePercentage);
        self::assertTrue($data->displaySalePrice);
    }

    public function testRegulationPriceReplacesListPrice(): void
    {
        $product = $this->product(
            base: $this->price(70.00, 100.00, 85.00),
            calculatedPrices: [],
            cheapest: $this->cheapestPrice(70.00, hasRange: false, listPrice: 100.00),
            displayParent: false,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertFalse($data->hasListPrice);
        self::assertNull($data->listPricePercentage);
        self::assertTrue($data->hasRegulationPrice);
        self::assertSame(17.65, $data->regulationPricePercentage);
        self::assertTrue($data->displaySalePrice);
        self::assertTrue($data->showDiscountBadge);
        self::assertSame(17.65, $data->discountPercent);
    }

    public function testRegulationPriceWithoutSavingIsNoSalePrice(): void
    {
        $product = $this->product(
            base: $this->price(90.00, 100.00, 85.00),
            calculatedPrices: [],
            cheapest: $this->cheapestPrice(90.00, hasRange: false, listPrice: 100.00),
            displayParent: false,
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertTrue($data->hasRegulationPrice);
        self::assertNull($data->regulationPricePercentage);
        self::assertFalse($data->hasListPrice);
        self::assertFalse($data->displaySalePrice);
        self::assertFalse($data->showDiscountBadge);
    }

    public function testVariantWithParentIdDoesNotTriggerDisplayParent(): void
    {
        $product = $this->product(
            base: $this->price(20.00),
            calculatedPrices: [$this->price(18.00, 20.00)],
            cheapest: $this->cheapestPrice(15.00, hasRange: true),
            displayParent: true,
            parentId: 'parent-1',
        );

        $data = (new ProductPriceResolver())->resolve($product);

        self::assertSame(18.00, $data->price->getUnitPrice());
        self::assertFalse($data->displayFromVariants);
        self::assertFalse($data->showFromPrefix);
        self::assertTrue($data->showDiscountBadge);
        self::assertSame(10.0, $data->discountPercent);
    }

    /**
     * @param list<CalculatedPrice> $calculatedPrices
     */
    private function product(
        CalculatedPrice $base,
        array $calculatedPrices,
        CalculatedCheapestPrice $cheapest,
        bool $displayParent,
        ?string $parentId = null,
    ): SalesChannelProductEntity {
        $product = new SalesChannelProductEntity();
        $product->setId('product-1');
        $product->setParentId($parentId);
        $product->setCalculatedPrice($base);
        $product->setCalculatedPrices(new PriceCollection($calculatedPrices));
        $product->setCalculatedCheapestPrice($cheapest);
        $product->setVariantListingConfig(new VariantListingConfig($displayParent, null, null));

        return $product;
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

    private function cheapestPrice(float $unitPrice, bool $hasRange, ?float $listPrice = null): CalculatedCheapestPrice
    {
        $cheapest = CalculatedCheapestPrice::createFrom($this->price($unitPrice, $listPrice));
        $cheapest->setHasRange($hasRange);

        return $cheapest;
    }
}
