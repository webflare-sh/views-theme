<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Service;

use Webflare\ViewsTheme\Struct\ProductPriceData;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;

final class ProductPriceResolver
{
    public function resolve(SalesChannelProductEntity $product): ProductPriceData
    {
        $prices = $product->getCalculatedPrices();
        $base = $product->getCalculatedPrice();
        $hasRange = $prices->count() > 1;

        $real = $base;
        if ($prices->count() > 0) {
            $last = $prices->last();
            if ($last instanceof CalculatedPrice) {
                $real = $last;
            }
        }

        $variantConfig = $product->getVariantListingConfig();
        $displayParent = $variantConfig !== null
            && $variantConfig->getDisplayParent()
            && $product->getParentId() === null;

        $display = $real;
        $displayFromVariants = false;
        if ($displayParent) {
            $cheapest = $product->getCalculatedCheapestPrice();
            $displayFromVariants = $cheapest->hasRange()
                || $real->getUnitPrice() !== $cheapest->getUnitPrice();
            $display = $cheapest;
        }

        $displayListPrice = $display->getListPrice();
        $hasListPrice = $displayListPrice !== null && $displayListPrice->getPercentage() > 0;

        $sourceListPrice = $real->getListPrice();
        $sourceHasListPrice = $sourceListPrice !== null && $sourceListPrice->getPercentage() > 0;
        $showDiscountBadge = $sourceHasListPrice && !$hasRange && !$displayFromVariants;

        return new ProductPriceData(
            price: $display,
            prices: $prices,
            displayFromVariants: $displayFromVariants,
            hasListPrice: $hasListPrice,
            showFromPrefix: $hasRange || $displayFromVariants,
            hasReferencePrice: $display->getReferencePrice() !== null,
            hasRegulationPrice: $display->getRegulationPrice()?->getPrice() !== null,
            showDiscountBadge: $showDiscountBadge,
            discountPercent: $showDiscountBadge ? $sourceListPrice->getPercentage() : null,
        );
    }
}
