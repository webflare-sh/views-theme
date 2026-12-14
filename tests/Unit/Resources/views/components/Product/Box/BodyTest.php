<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\Box;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Content\Product\Aggregate\ProductManufacturer\ProductManufacturerEntity;
use Shopware\Core\Content\Product\DataAbstractionLayer\VariantListingConfig;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Webflare\ViewsTheme\Resources\views\components\Product\Box\Body;

final class BodyTest extends TestCase
{
    public function testDefaults(): void
    {
        $component = new Body();

        self::assertTrue($component->showDescription);
        self::assertTrue($component->showVariations);
        self::assertFalse($component->showManufacturer);
        self::assertFalse($component->showDelivery);
        self::assertFalse($component->showVariationsBlock);
        self::assertFalse($component->showManufacturerBlock);
        self::assertFalse($component->showDeliveryBlock);
        self::assertFalse($component->visible);
    }

    public function testNonProductIgnoresManufacturerAndDeliveryFlags(): void
    {
        $hidden = $this->mount(
            product: null,
            showDescription: false,
            showVariations: true,
            showManufacturer: true,
            showDelivery: true,
        );

        self::assertFalse($hidden->showVariationsBlock);
        self::assertFalse($hidden->showManufacturerBlock);
        self::assertFalse($hidden->showDeliveryBlock);
        self::assertFalse($hidden->visible);

        $withDescription = $this->mount(
            product: null,
            showDescription: true,
            showManufacturer: true,
            showDelivery: true,
        );

        self::assertFalse($withDescription->showManufacturerBlock);
        self::assertFalse($withDescription->showDeliveryBlock);
        self::assertTrue($withDescription->visible);
    }

    public function testHiddenWhenAllBlocksOff(): void
    {
        $component = $this->mount(
            product: $this->product(manufacturerTranslatedName: 'Acme'),
            showDescription: false,
            showVariations: true,
            showManufacturer: false,
            showDelivery: false,
        );

        self::assertFalse($component->showVariationsBlock);
        self::assertFalse($component->showManufacturerBlock);
        self::assertFalse($component->showDeliveryBlock);
        self::assertFalse($component->visible);
    }

    public function testShowsManufacturerOnlyWhenFlagEnabledAndNamePresent(): void
    {
        $withTranslated = $this->mount(
            product: $this->product(manufacturerTranslatedName: 'Acme'),
            showDescription: false,
            showManufacturer: true,
        );

        self::assertTrue($withTranslated->showManufacturerBlock);
        self::assertFalse($withTranslated->showDeliveryBlock);
        self::assertTrue($withTranslated->visible);

        $withFallbackName = $this->mount(
            product: $this->product(manufacturerName: 'Fallback Corp'),
            showDescription: false,
            showManufacturer: true,
        );

        self::assertTrue($withFallbackName->showManufacturerBlock);
        self::assertTrue($withFallbackName->visible);

        $withoutManufacturer = $this->mount(
            product: $this->product(),
            showDescription: false,
            showManufacturer: true,
        );

        self::assertFalse($withoutManufacturer->showManufacturerBlock);
        self::assertFalse($withoutManufacturer->visible);

        $withEmptyManufacturerName = $this->mount(
            product: $this->product(manufacturerTranslatedName: '', manufacturerName: ''),
            showDescription: false,
            showManufacturer: true,
        );

        self::assertFalse($withEmptyManufacturerName->showManufacturerBlock);
        self::assertFalse($withEmptyManufacturerName->visible);
    }

    public function testShowsDeliveryWhenFlagEnabled(): void
    {
        $component = $this->mount(
            product: $this->product(),
            showDescription: false,
            showManufacturer: false,
            showDelivery: true,
        );

        self::assertFalse($component->showManufacturerBlock);
        self::assertTrue($component->showDeliveryBlock);
        self::assertTrue($component->visible);
    }

    public function testDisplayParentHidesVariationsButKeepsWishlistVisibility(): void
    {
        $product = $this->product(
            variations: [['group' => 'Color', 'option' => 'Blue']],
            displayParent: true,
            manufacturerTranslatedName: 'Acme',
        );

        $hiddenWithoutWishlistFlags = $this->mount(
            product: $product,
            showDescription: false,
            showVariations: true,
            showManufacturer: false,
            showDelivery: false,
        );

        self::assertFalse($hiddenWithoutWishlistFlags->showVariationsBlock);
        self::assertFalse($hiddenWithoutWishlistFlags->visible);

        $visibleWithWishlistFlags = $this->mount(
            product: $product,
            showDescription: false,
            showVariations: true,
            showManufacturer: true,
            showDelivery: true,
        );

        self::assertFalse($visibleWithWishlistFlags->showVariationsBlock);
        self::assertTrue($visibleWithWishlistFlags->showManufacturerBlock);
        self::assertTrue($visibleWithWishlistFlags->showDeliveryBlock);
        self::assertTrue($visibleWithWishlistFlags->visible);
    }

    private function mount(
        mixed $product = null,
        bool $showDescription = true,
        bool $showVariations = true,
        bool $showManufacturer = false,
        bool $showDelivery = false,
    ): Body {
        $component = new Body();
        $component->product = $product;
        $component->showDescription = $showDescription;
        $component->showVariations = $showVariations;
        $component->showManufacturer = $showManufacturer;
        $component->showDelivery = $showDelivery;
        $component->postMount([]);

        return $component;
    }

    /**
     * @param list<array<string, mixed>> $variations
     */
    private function product(
        array $variations = [],
        bool $displayParent = false,
        ?string $parentId = null,
        ?string $manufacturerTranslatedName = null,
        ?string $manufacturerName = null,
    ): SalesChannelProductEntity {
        $product = new SalesChannelProductEntity();
        $product->setId('product-1');
        $product->setParentId($parentId);
        $product->setVariation($variations);
        $product->setVariantListingConfig(new VariantListingConfig($displayParent, null, null));

        if ($manufacturerTranslatedName !== null || $manufacturerName !== null) {
            $manufacturer = new ProductManufacturerEntity();
            $manufacturer->setId('manufacturer-1');
            if ($manufacturerName !== null) {
                $manufacturer->setName($manufacturerName);
            }
            if ($manufacturerTranslatedName !== null) {
                $manufacturer->setTranslated(['name' => $manufacturerTranslatedName]);
            }
            $product->setManufacturer($manufacturer);
        }

        return $product;
    }
}
