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

        // Like core: a "From" price never shows a sale price, and a regulation
        // price replaces the list price as the reference for the saving.
        $isFromPrice = $hasRange || $displayFromVariants;
        $hasRegulationPrice = $display->getRegulationPrice()?->getPrice() !== null;

        $displayListPrice = $display->getListPrice();
        $hasListPrice = $displayListPrice !== null
            && $displayListPrice->getPercentage() > 0
            && !$hasRegulationPrice
            && !$isFromPrice;

        $regulationPercentage = $display->getRegulationPrice()?->getPercentage() ?? 0.0;
        $showRegulationSaving = $hasRegulationPrice && $regulationPercentage > 0 && !$isFromPrice;

        // Badge like core: the regulation price, if any, else the list price.
        $badgeReference = $real->getRegulationPrice() ?? $real->getListPrice();
        $badgePercentage = $badgeReference?->getPercentage() ?? 0.0;
        $showDiscountBadge = $badgePercentage > 0 && !$isFromPrice;

        return new ProductPriceData(
            price: $display,
            prices: $prices,
            displayFromVariants: $displayFromVariants,
            hasListPrice: $hasListPrice,
            showFromPrefix: $isFromPrice,
            hasReferencePrice: $display->getReferencePrice() !== null,
            hasRegulationPrice: $hasRegulationPrice,
            showDiscountBadge: $showDiscountBadge,
            discountPercent: $showDiscountBadge ? $badgePercentage : null,
            listPricePercentage: $hasListPrice ? $displayListPrice->getPercentage() : null,
            regulationPricePercentage: $showRegulationSaving ? $regulationPercentage : null,
            displaySalePrice: $hasListPrice || $showRegulationSaving,
        );
    }
}
