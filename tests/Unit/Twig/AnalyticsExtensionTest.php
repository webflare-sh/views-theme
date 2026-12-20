<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Twig;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemCollection;
use Shopware\Core\Checkout\Order\Aggregate\OrderLineItem\OrderLineItemEntity;
use Shopware\Core\Checkout\Order\OrderEntity;
use Shopware\Core\Checkout\Payment\PaymentMethodEntity;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\Currency\CurrencyEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Twig\AnalyticsExtension;

final class AnalyticsExtensionTest extends TestCase
{
    private AnalyticsExtension $extension;

    protected function setUp(): void
    {
        $shipping = new ShippingMethodEntity();
        $shipping->setId('standard');
        $shipping->setTranslated(['name' => 'Standard']);
        $payment = new PaymentMethodEntity();
        $payment->setId('invoice');
        $payment->setTranslated(['name' => 'Invoice']);
        $currency = new CurrencyEntity();
        $currency->setIsoCode('EUR');

        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getCurrency')->willReturn($currency);
        $context->method('getShippingMethod')->willReturn($shipping);
        $context->method('getPaymentMethod')->willReturn($payment);
        $request = new Request();
        $request->attributes->set(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_CONTEXT_OBJECT, $context);
        $stack = new RequestStack();
        $stack->push($request);

        $this->extension = new AnalyticsExtension(new SalesChannelContextAccessor($stack));
    }

    public function testDetailUsesSkuTranslatedNameAndStructuredBreadcrumb(): void
    {
        $product = new SalesChannelProductEntity();
        $product->setId('variant');
        $product->setParentId('parent');
        $product->setProductNumber('SKU-1');
        $product->setTranslated(['name' => 'Shoe']);
        $product->setVariation([['option' => 'Black'], ['option' => '42']]);
        $product->setCalculatedPrice(new CalculatedPrice(20, 20, new CalculatedTaxCollection(), new TaxRuleCollection()));
        $page = [
            'product' => $product,
            'breadcrumb' => [(object) ['name' => 'Sport'], ['translated' => ['name' => 'Running']], 'A', 'B', 'C', 'D'],
        ];

        [$view] = $this->extension->page($page, 'frontend.detail.page', ['active' => true]);
        self::assertSame('view_item', $view['name']);
        self::assertSame(20.0, $view['parameters']['value']);
        self::assertSame('EUR', $view['parameters']['currency']);
        $item = $view['parameters']['items'][0];
        self::assertSame('SKU-1', $item['item_id']);
        self::assertSame('Shoe', $item['item_name']);
        self::assertSame('parent', $item['_parentId']);
        self::assertSame('Black, 42', $item['item_variant']);
        self::assertSame('Sport', $item['item_category']);
        self::assertSame('Running', $item['item_category2']);
        self::assertSame('C', $item['item_category5']);
        self::assertArrayNotHasKey('item_category6', $item);
    }

    public function testSearchListUsesOffsetAndLoadedCategoryAssociations(): void
    {
        $products = [
            ['id' => 'a', 'productNumber' => ' ', 'seoCategory' => ['breadcrumb' => ['Sport', 'Running']]],
            ['id' => 'b', 'categories' => [['name' => 'Outdoor']], 'manufacturer' => ['translated' => ['name' => 'Brand']]],
        ];
        $result = ['entities' => $products, 'criteria' => ['offset' => 40]];
        $list = $this->extension->listing($result, 'search', 'Search results', null, ' shoes ');
        self::assertSame('search', $list['item_list_id']);
        self::assertSame('shoes', $list['search_term']);
        self::assertSame([40, 41], array_column($list['items'], 'index'));
        self::assertSame('Search results', $list['items'][0]['item_list_name']);
        self::assertSame('a', $list['items'][0]['item_id']);
        self::assertSame('Running', $list['items'][0]['item_category2']);
        self::assertSame('Outdoor', $list['items'][1]['item_category']);
        self::assertSame('Brand', $list['items'][1]['item_brand']);

        $result = ['entities' => $products, 'page' => 3, 'limit' => 12];
        self::assertSame(24, $this->extension->listing($result)['items'][0]['index']);
        $page = ['searchTerm' => ' shoes '];
        self::assertSame([
            ['name' => 'view_search_results', 'parameters' => ['search_term' => 'shoes']],
        ], $this->extension->page($page, 'frontend.search.page', ['active' => true]));
        self::assertSame([], $this->extension->page($page, 'frontend.home.page', ['active' => true]));
    }

    public function testPartialEntitiesCanOmitSkuAndCalculatedPrice(): void
    {
        $product = new SalesChannelProductEntity();
        $product->setId('ref');
        self::assertSame('ref', $this->extension->product($product)['item_id']);

        $line = new OrderLineItemEntity();
        $line->setId('line');
        $line->setGood(true);
        $line->setQuantity(1);
        $line->setReferencedId('ref');
        $line->setUnitPrice(5.5);
        $order = new OrderEntity();
        $order->setLineItems(new OrderLineItemCollection([$line]));
        $item = $this->extension->cart($order)['items'][0];
        self::assertSame('ref', $item['item_id']);
        self::assertSame(5.5, $item['price']);
    }

    public function testCartUsesOnlyGoodsAndDeduplicatesExplicitCouponCodes(): void
    {
        $cart = $this->extension->cart($this->order());
        self::assertSame('USD', $cart['currency']);
        self::assertSame(12.5, $cart['value']);
        self::assertSame(3.0, $cart['shipping']);
        self::assertSame(2.5, $cart['tax']);
        self::assertSame('SAVE, EXTRA', $cart['coupon']);
        self::assertCount(1, $cart['items']);
        $item = $cart['items'][0];
        self::assertSame('line', $item['_id']);
        self::assertSame('product', $item['_productId']);
        self::assertSame('SKU-2', $item['item_id']);
        self::assertSame(8.0, $item['price']);
        self::assertSame(2, $item['quantity']);
        self::assertSame('Blue', $item['item_variant']);
        self::assertSame('Shoes', $item['item_category']);
    }

    public function testRegistrationAndConfirmationOnlyIncludeShippingForPhysicalProducts(): void
    {
        $cart = new Cart('test');
        $line = new LineItem('line', LineItem::PRODUCT_LINE_ITEM_TYPE, 'ref');
        $line->setGood(true);
        $line->setLabel('Shoe');
        $line->setPrice(new CalculatedPrice(8, 8, new CalculatedTaxCollection(), new TaxRuleCollection()));
        $line->setPayloadValue(LineItem::PAYLOAD_PRODUCT_TYPE, ProductDefinition::TYPE_PHYSICAL);
        $cart->add($line);
        $page = ['cart' => $cart];
        $analytics = ['active' => true];

        $events = $this->extension->page($page, 'frontend.checkout.confirm.page', $analytics);
        self::assertSame(['add_shipping_info', 'add_payment_info'], array_column($events, 'name'));
        self::assertSame('ref', $events[0]['parameters']['items'][0]['item_id']);
        self::assertSame('Standard', $events[0]['parameters']['shipping_tier']);
        self::assertSame('standard', $events[0]['parameters']['_methodId']);
        self::assertSame('Invoice', $events[1]['parameters']['payment_type']);
        self::assertSame('invoice', $events[1]['parameters']['_methodId']);
        $register = $this->extension->page($page, 'frontend.checkout.register.page', $analytics);
        self::assertSame(['add_shipping_info'], array_column($register, 'name'));
        self::assertTrue($register[0]['onSubmit']);

        $line->setPayloadValue(LineItem::PAYLOAD_PRODUCT_TYPE, ProductDefinition::TYPE_DIGITAL);
        $events = $this->extension->page($page, 'frontend.checkout.confirm.page', $analytics);
        self::assertSame(['add_payment_info'], array_column($events, 'name'));
        self::assertSame([], $this->extension->page($page, 'frontend.checkout.register.page', $analytics));
    }

    public function testPurchaseGuardsAndEnhancedConversionNormalization(): void
    {
        $page = ['order' => $this->order()];
        $route = 'frontend.checkout.finish.page';
        $settings = ['active' => true, 'trackOrders' => true, 'enhancedConversions' => true];
        foreach (['active', 'trackOrders'] as $setting) {
            self::assertSame([], $this->extension->page($page, $route, [$setting => false] + $settings));
        }
        self::assertSame([], $this->extension->page(['changedPayment' => true] + $page, $route, $settings));
        self::assertSame([], $this->extension->page(['order' => ['orderNumber' => ' ']], $route, $settings));
        foreach (['gmail.com', 'googlemail.com', 'example.invalid'] as $domain) {
            $page['order']['orderCustomer'] = ['email' => ' X.Y@' . strtoupper($domain) . ' '];
            [$purchase] = $this->extension->page($page, $route, $settings);
            $local = $domain === 'example.invalid' ? 'x.y' : 'xy';
            self::assertSame('purchase', $purchase['name']);
            self::assertSame('ORDER-1', $purchase['parameters']['transaction_id']);
            self::assertSame(hash('sha256', $local . '@' . $domain), $purchase['emailHash']);
            self::assertStringNotContainsString('@', json_encode($purchase, JSON_THROW_ON_ERROR));
            self::assertArrayNotHasKey('emailHash', $purchase['parameters']);
        }
        [$purchase] = $this->extension->page($page, $route, ['enhancedConversions' => false] + $settings);
        self::assertArrayNotHasKey('emailHash', $purchase);
    }

    /**
     * @return array<string, mixed>
     */
    private function order(): array
    {
        return [
            'orderNumber' => 'ORDER-1',
            'currency' => ['isoCode' => 'USD'],
            'price' => ['positionPrice' => 12.5, 'calculatedTaxes' => ['amount' => 2.5]],
            'shippingCosts' => ['totalPrice' => 3.0],
            'lineItems' => [
                [
                    'id' => 'line', 'productId' => 'product', 'good' => true, 'quantity' => 2,
                    'label' => 'Shoe', 'price' => ['unitPrice' => 8.0],
                    'payload' => [
                        'productNumber' => 'SKU-2',
                        'options' => [['option' => 'Blue']],
                        'categoryNames' => ['Shoes'],
                    ],
                ],
                ['good' => false, 'payload' => ['code' => 'SAVE']],
                ['good' => false, 'payload' => ['code' => 'SAVE']],
                ['good' => false, 'payload' => []],
                ['good' => false, 'payload' => ['code' => 'EXTRA']],
            ],
        ];
    }
}
