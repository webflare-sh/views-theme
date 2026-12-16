<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Webflare\ViewsTheme\Resources\views\components\LineItem;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\LineItem\LineItem as CartLineItem;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;

final class LineItemTest extends TestCase
{
    public function testProductWinsOverDiscountLikePrice(): void
    {
        $lineItem = $this->cart(CartLineItem::PRODUCT_LINE_ITEM_TYPE, good: false, totalPrice: -5.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PRODUCT, $component->typeComponent);
        self::assertSame($this->fullProps($lineItem), $component->typeProps);
    }

    public function testDiscountTypeIsPromotionEvenWhenGood(): void
    {
        $lineItem = $this->cart(CartLineItem::DISCOUNT_LINE_ITEM, good: true, totalPrice: 10.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PROMOTION, $component->typeComponent);
        self::assertSame($this->promotionProps($lineItem), $component->typeProps);
    }

    public function testNotGoodWithNonPositiveTotalIsPromotion(): void
    {
        $lineItem = $this->cart(CartLineItem::CREDIT_LINE_ITEM_TYPE, good: false, totalPrice: 0.0);
        $component = $this->mount(
            $lineItem,
            showRemoveButton: false,
            layout: 'grid',
            tag: 'div',
            nestingLevel: 1,
            currency: 'USD',
        );

        self::assertSame(LineItem::PROMOTION, $component->typeComponent);
        self::assertSame([
            'lineItem' => $lineItem,
            'tag' => 'div',
            'layout' => 'grid',
            'showRemoveButton' => false,
            'nestingLevel' => 1,
            'currency' => 'USD',
        ], $component->typeProps);
        self::assertArrayNotHasKey('showQuantitySelect', $component->typeProps);
        self::assertArrayNotHasKey('showPrice', $component->typeProps);
        self::assertArrayNotHasKey('deliveries', $component->typeProps);
    }

    public function testProductForwardsCurrency(): void
    {
        $lineItem = $this->cart(CartLineItem::PRODUCT_LINE_ITEM_TYPE, good: true, totalPrice: 15.0);
        $component = $this->mount($lineItem, nestingLevel: 1, currency: 'GBP');

        self::assertSame(LineItem::PRODUCT, $component->typeComponent);
        self::assertSame('GBP', $component->typeProps['currency']);
        self::assertSame(1, $component->typeProps['nestingLevel']);
    }

    public function testNotGoodWithPositiveTotalIsProduct(): void
    {
        $lineItem = $this->cart(CartLineItem::CUSTOM_LINE_ITEM_TYPE, good: false, totalPrice: 5.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PRODUCT, $component->typeComponent);
        self::assertSame($this->fullProps($lineItem), $component->typeProps);
    }

    public function testGoodPromotionTypeIsProduct(): void
    {
        $lineItem = $this->cart(CartLineItem::PROMOTION_LINE_ITEM_TYPE, good: true, totalPrice: -1.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PRODUCT, $component->typeComponent);
    }

    public function testContainer(): void
    {
        $lineItem = $this->cart(CartLineItem::CONTAINER_LINE_ITEM, good: true, totalPrice: 12.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PRODUCT, $component->typeComponent);
        self::assertSame($this->fullProps($lineItem), $component->typeProps);
    }

    public function testDiscountLikeContainerIsPromotion(): void
    {
        $lineItem = $this->cart(CartLineItem::CONTAINER_LINE_ITEM, good: false, totalPrice: -1.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PROMOTION, $component->typeComponent);
        self::assertSame($this->promotionProps($lineItem), $component->typeProps);
    }

    public function testUnknownTypeIsProduct(): void
    {
        $lineItem = $this->cart('plugin-custom', good: true, totalPrice: 3.0);
        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PRODUCT, $component->typeComponent);
        self::assertArrayHasKey('showQuantitySelect', $component->typeProps);
        self::assertArrayHasKey('showPrice', $component->typeProps);
        self::assertArrayHasKey('nestingLevel', $component->typeProps);
        self::assertArrayHasKey('currency', $component->typeProps);
    }

    public function testOrderLineItemUsesGetGood(): void
    {
        $lineItem = new OrderLineItemEntity();
        $lineItem->setId('order-line-1');
        $lineItem->setType(CartLineItem::CUSTOM_LINE_ITEM_TYPE);
        $lineItem->setGood(false);
        $lineItem->setPrice($this->price(-8.0));

        $component = $this->mount($lineItem);

        self::assertSame(LineItem::PROMOTION, $component->typeComponent);
        self::assertSame($this->promotionProps($lineItem), $component->typeProps);
    }

    public function testMissingLineItemDoesNotResolve(): void
    {
        $component = new LineItem();
        $component->postMount([]);

        self::assertSame('', $component->typeComponent);
        self::assertSame([], $component->typeProps);
    }

    private function mount(
        CartLineItem|OrderLineItemEntity $lineItem,
        bool $showRemoveButton = true,
        string $layout = 'stacked',
        string $tag = 'li',
        int $nestingLevel = 0,
        ?string $currency = null,
    ): LineItem {
        $component = new LineItem();
        $component->lineItem = $lineItem;
        $component->showRemoveButton = $showRemoveButton;
        $component->layout = $layout;
        $component->tag = $tag;
        $component->nestingLevel = $nestingLevel;
        $component->currency = $currency;
        $component->deliveries = ['delivery-1'];
        $component->postMount(['class' => 'vi-cart-items__item']);

        return $component;
    }

    /**
     * @return array<string, mixed>
     */
    private function fullProps(CartLineItem|OrderLineItemEntity $lineItem): array
    {
        return [
            'lineItem' => $lineItem,
            'tag' => 'li',
            'layout' => 'stacked',
            'showRemoveButton' => true,
            'nestingLevel' => 0,
            'currency' => null,
            'showQuantitySelect' => true,
            'showPrice' => true,
            'deliveries' => ['delivery-1'],
            'displayMode' => $lineItem instanceof OrderLineItemEntity ? 'order' : 'default',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function promotionProps(CartLineItem|OrderLineItemEntity $lineItem): array
    {
        return [
            'lineItem' => $lineItem,
            'tag' => 'li',
            'layout' => 'stacked',
            'showRemoveButton' => true,
            'nestingLevel' => 0,
            'currency' => null,
        ];
    }

    private function cart(string $type, bool $good, float $totalPrice): CartLineItem
    {
        $lineItem = new CartLineItem('line-1', $type, 'ref-1', 1);
        $lineItem->setGood($good);
        $lineItem->setPrice($this->price($totalPrice));

        return $lineItem;
    }

    private function price(float $totalPrice): CalculatedPrice
    {
        return new CalculatedPrice(
            $totalPrice,
            $totalPrice,
            new CalculatedTaxCollection(),
            new TaxRuleCollection(),
            1,
        );
    }
}
