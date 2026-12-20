<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Analytics;

use Shopware\Core\Checkout\Cart\Price\Struct\CalculatedPrice;
use Shopware\Core\Checkout\Cart\Tax\Struct\CalculatedTaxCollection;
use Shopware\Core\Checkout\Cart\Tax\Struct\TaxRuleCollection;
use Shopware\Core\Content\Product\SalesChannel\SalesChannelProductEntity;
use Shopware\Core\Framework\Uuid\Uuid;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Environment;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Twig\TwigTest;
use Webflare\ViewsTheme\Resources\views\components\Checkout\Success\Header;
use Webflare\ViewsTheme\Resources\views\components\Page\Title;
use Webflare\ViewsTheme\Resources\views\components\Product\Action\Buy;
use Webflare\ViewsTheme\Resources\views\components\Product\Box;
use Webflare\ViewsTheme\Resources\views\components\Product\Listing;
use Webflare\ViewsTheme\Resources\views\components\Shipping\Selection;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;
use Shopware\Core\Checkout\Cart\Cart;
use Shopware\Core\Checkout\Cart\LineItem\LineItem;
use Shopware\Core\Checkout\Shipping\ShippingMethodCollection;
use Shopware\Core\Checkout\Shipping\ShippingMethodEntity;
use Shopware\Core\Content\Product\ProductDefinition;
use Shopware\Core\System\Currency\CurrencyFormatter;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPage;
use Symfony\Contracts\Translation\TranslatorInterface;

final class Ga4HooksTest extends ComponentRenderTestCase
{
    private ?object $twigContext = null;

    public function testHiddenLineItemsMatchTheCoreAttributes(): void
    {
        $this->twigContext = $this->salesContext();
        $unit = $this->line('line-1', null, 'ref-1', 'Tee & "Quote"', 2, 7.0, 14.0, 'SW-1', 'Acme', ['Home', 'Tea & More'], [
            (object) ['option' => 'Blue'],
            (object) ['option' => 'M'],
        ]);
        $total = $this->line('line-2', 'product-2', null, 'Mug', 1, 3.5, 9.0, null, '', []);
        $coupon = (object) [
            'id' => 'promo-1',
            'good' => false,
            'label' => 'Summer',
            'payload' => (object) ['code' => 'SUMMER'],
            'price' => (object) ['unitPrice' => -5.0, 'totalPrice' => -5.0],
        ];
        $automatic = (object) [
            'id' => 'promo-2',
            'good' => false,
            'label' => 'Auto deal',
            'payload' => (object) [],
            'price' => (object) ['unitPrice' => -1.0, 'totalPrice' => -1.0],
        ];

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Analytics:LineItems :cart="cart" :storefrontAnalytics="analytics" />',
            [
                'cart' => $this->cart([$unit, $total, $coupon, $automatic]),
                'analytics' => $this->activeAnalytics(),
                'context' => $this->salesContext(),
            ],
            ['ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems']],
        );

        self::assertMatchesRegularExpression(
            '/class="[^"]*\bhidden-line-items-information\b[^"]*"\s+data-currency="EUR"\s+data-shipping="4.9"\s+data-value="7.5"\s+data-tax="1.9"/',
            $html,
        );
        self::assertStringNotContainsString('data-value="11.9"', $html);
        self::assertStringContainsString('data-id="ref-1"', $html);
        self::assertStringContainsString('data-line-item-id="line-1"', $html);
        self::assertStringContainsString('data-sku="SW-1"', $html);
        self::assertStringContainsString('data-name="Tee &amp; &quot;Quote&quot;"', $html);
        self::assertStringContainsString('data-quantity="2"', $html);
        self::assertStringContainsString('data-price="7"', $html);
        self::assertStringNotContainsString('data-price="14"', $html);
        self::assertStringContainsString('data-brand="Acme"', $html);
        self::assertStringContainsString('data-variant="Blue, M"', $html);
        self::assertStringContainsString('data-category-1="Home"', $html);
        self::assertStringContainsString('data-category-2="Tea&#x20;&amp;&#x20;More"', $html);
        self::assertStringContainsString('data-id="product-2"', $html);
        self::assertStringContainsString('data-line-item-id="line-2"', $html);
        self::assertStringContainsString('data-sku="product-2"', $html);
        self::assertStringContainsString('data-price="3.5"', $html);
        self::assertStringContainsString('data-variant=""', $html);
        self::assertStringNotContainsString('data-category-1=""', $html);
        self::assertStringContainsString('data-component="ViewsTheme:Analytics:LineItems"', $html);
        self::assertStringContainsString('class="hidden-line-item-coupon" data-code="SUMMER"', $html);
        self::assertStringNotContainsString('data-id="promo-1"', $html);
        self::assertStringNotContainsString('data-price="-5"', $html);
        self::assertStringNotContainsString('Auto deal', $html);
    }

    public function testHiddenLineItemsAreOmittedWhenAnalyticsIsInactive(): void
    {
        $this->twigContext = $this->salesContext();
        $cart = $this->cart([$this->line('line-1', 'product-1', null, 'Tee', 1, 10.0, 10.0, 'SW-1', 'Acme', [])]);
        $inactive = new class {
            public function isActive(): bool
            {
                return false;
            }
        };

        $off = $this->renderComponent(
            '<twig:ViewsTheme:Analytics:LineItems :cart="cart" :storefrontAnalytics="analytics" />',
            [
                'cart' => $cart,
                'analytics' => $inactive,
                'context' => $this->salesContext(),
            ],
            ['ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems']],
        );
        self::assertStringNotContainsString('hidden-line-items-information', $off);

        $missing = $this->renderComponent(
            '<twig:ViewsTheme:Analytics:LineItems :cart="cart" />',
            [
                'cart' => $cart,
                'context' => $this->salesContext(),
            ],
            ['ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems']],
        );
        self::assertStringNotContainsString('hidden-line-items-information', $missing);
    }

    public function testHiddenLineItemsAreOmittedWithoutACart(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Analytics:LineItems />',
            [],
            ['ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems']],
        );

        self::assertStringNotContainsString('hidden-line-items-information', $html);
    }

    public function testCartCheckoutAndFinishMountTheHiddenLineItems(): void
    {
        $this->twigContext = $this->salesContext();
        $cart = $this->cart([$this->line('line-1', 'product-1', null, 'Tee', 1, 10.0, 10.0, 'SW-1', 'Acme', [])]);
        $order = $this->cart([$this->line('line-1', 'product-1', null, 'Tee', 1, 10.0, 10.0, 'SW-1', 'Acme', [])]);
        $page = (object) ['cart' => $cart, 'order' => $order];

        $analytics = $this->activeAnalytics();

        $cartHtml = $this->renderComponent(
            '<twig:ViewsTheme:Cart:Page :page="page" :storefrontAnalytics="analytics" />',
            ['page' => $page, 'analytics' => $analytics, 'context' => $this->salesContext()],
            [
                'ViewsTheme:Cart:Page' => ['Cart', 'Page'],
                'ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems'],
            ] + $this->stubs(['Cart:Flashes', 'Page:Title', 'LineItems:Table', 'Cart:Page:Aside']),
            $this->stubTemplate(),
        );
        self::assertStringContainsString('hidden-line-items-information', $cartHtml);
        self::assertStringContainsString('data-id="product-1"', $cartHtml);

        $drawerHtml = $this->renderComponent(
            '<twig:ViewsTheme:Cart:Drawer:Body :page="page" :storefrontAnalytics="analytics" />',
            ['page' => $page, 'analytics' => $analytics, 'context' => $this->salesContext()],
            [
                'ViewsTheme:Cart:Drawer:Body' => ['Cart', 'Drawer', 'Body'],
                'ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems'],
            ] + $this->stubs(['Cart:Flashes', 'Cart:Items', 'Cart:Drawer:Footer']),
            $this->stubTemplate(),
        );
        self::assertStringContainsString('hidden-line-items-information', $drawerHtml);

        $pendingHtml = $this->renderComponent(
            '<twig:ViewsTheme:Cart:Drawer:Body />',
            ['context' => $this->salesContext()],
            [
                'ViewsTheme:Cart:Drawer:Body' => ['Cart', 'Drawer', 'Body'],
                'ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems'],
            ] + $this->stubs(['Spinner']),
            $this->stubTemplate(),
        );
        self::assertStringNotContainsString('hidden-line-items-information', $pendingHtml);

        $confirmHtml = $this->renderComponent(
            '<twig:ViewsTheme:Checkout:Confirm:Main :page="page" :storefrontAnalytics="analytics" />',
            ['page' => $page, 'analytics' => $analytics, 'context' => $this->salesContext()],
            [
                'ViewsTheme:Checkout:Confirm:Main' => ['Checkout', 'Confirm', 'Main'],
                'ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems'],
            ] + $this->stubs(['Checkout:Addresses', 'Checkout:Methods', 'LineItems:Table']),
            $this->stubTemplate(),
        );
        self::assertStringContainsString('hidden-line-items-information', $confirmHtml);

        $finishHtml = $this->renderComponent(
            '<twig:ViewsTheme:Checkout:Success:Page :page="page" :storefrontAnalytics="analytics" />',
            ['page' => $page, 'analytics' => $analytics, 'context' => $this->salesContext()],
            [
                'ViewsTheme:Checkout:Success:Page' => ['Checkout', 'Success', 'Page'],
                'ViewsTheme:Analytics:LineItems' => ['Analytics', 'LineItems'],
            ] + $this->stubs(['Cart:Flashes', 'Checkout:Success:Header', 'Checkout:Success:Main', 'Checkout:Success:Aside']),
            $this->stubTemplate(),
        );
        self::assertStringContainsString('hidden-line-items-information', $finishHtml);
        self::assertStringContainsString('data-currency="EUR"', $finishHtml);
    }

    public function testBuyFormPublishesTheCoreAddToCartHooks(): void
    {
        $product = (object) [
            'id' => 'product-1',
            'translated' => (object) ['name' => 'Tee'],
            'manufacturer' => (object) ['name' => 'Acme'],
        ];

        $html = $this->renderComponent(
            '<twig:ViewsTheme:Product:Action:Buy :product="product" />',
            ['product' => $product],
            [
                'ViewsTheme:Product:Action:BuyParameter' => ['Product', 'Action', 'BuyParameter'],
                'ViewsTheme:Button' => ['Button'],
            ],
            [],
            [
                'ViewsTheme:Product:Action:Buy' => [
                    'class' => Buy::class,
                    'factory' => static fn (): Buy => new Buy(),
                    'template' => ['Product', 'Action', 'Buy'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        self::assertMatchesRegularExpression('/<form\b[^>]*\bdata-add-to-cart="true"/', $html);
        self::assertStringContainsString('name="product-name" value="Tee"', $html);
        self::assertStringContainsString('name="brand-name" value="Acme"', $html);
        self::assertStringContainsString('name="lineItems[product-1][id]" value="product-1"', $html);
    }

    public function testRemoveButtonAndCheckoutLinkUseTheCoreSelectors(): void
    {
        $lineItem = (object) ['id' => 'line-1', 'label' => 'Tee'];

        $remove = $this->renderComponent(
            '<twig:ViewsTheme:LineItem:Remove :lineItem="lineItem" />',
            ['lineItem' => $lineItem],
            [
                'ViewsTheme:LineItem:Remove' => ['LineItem', 'Remove'],
                'ViewsTheme:Button' => ['Button'],
            ],
        );
        self::assertMatchesRegularExpression('/<button\b[^>]*\bline-item-remove-button\b/', $remove);
        self::assertMatchesRegularExpression('/<button\b[^>]*\bdata-product-id="line-1"/', $remove);

        $checkout = $this->renderComponent(
            '<twig:ViewsTheme:Cart:Action:Checkout />',
            [],
            [
                'ViewsTheme:Cart:Action:Checkout' => ['Cart', 'Action', 'Checkout'],
                'ViewsTheme:Button' => ['Button'],
            ],
        );
        self::assertMatchesRegularExpression('/<a\b[^>]*\bbegin-checkout-btn\b/', $checkout);
        self::assertMatchesRegularExpression('/<a\b[^>]*\bdata-component="ViewsTheme:Cart:Action:Checkout"/', $checkout);
    }

    public function testAddByNumberFormUsesTheCoreContract(): void
    {
        $html = $this->renderComponent(
            '<twig:ViewsTheme:Cart:AddProductForm />',
            [],
            [
                'ViewsTheme:Cart:AddProductForm' => ['Cart', 'AddProductForm'],
                'ViewsTheme:Form:Input:Group' => ['Form', 'Input', 'Group'],
                'ViewsTheme:Form:Input' => ['Form', 'Input'],
                'ViewsTheme:Form:Violation' => ['Form', 'Violation'],
                'ViewsTheme:Button' => ['Button'],
            ],
        );

        self::assertMatchesRegularExpression('/<div class="cart-add-product-container">\s*<form\b/', $html);
        self::assertMatchesRegularExpression('/<input\b(?=[^>]*\bform-control\b)(?=[^>]*\bname="number")[^>]*>/', $html);
    }

    public function testShippingAndPaymentRadiosExposeTheCoreDescription(): void
    {
        $method = new ShippingMethodEntity();
        $method->setId('standard');
        $method->setTranslated(['name' => 'Standard', 'description' => 'Free and fast']);

        $cart = new Cart('customer');
        $item = new LineItem(Uuid::randomHex(), LineItem::PRODUCT_LINE_ITEM_TYPE);
        $item->setPayloadValue(LineItem::PAYLOAD_PRODUCT_TYPE, ProductDefinition::TYPE_PHYSICAL);
        $cart->add($item);

        $page = new CheckoutConfirmPage();
        $page->setCart($cart);
        $page->setShippingMethods(new ShippingMethodCollection([$method]));

        $shipping = $this->renderComponent(
            '<twig:ViewsTheme:Shipping:Selection :page="page" selectedId="standard" />',
            ['page' => $page],
            [
                'ViewsTheme:Checkout:Method:Form' => ['Checkout', 'Method', 'Form'],
                'ViewsTheme:Form:Selection' => ['Form', 'Selection'],
                'ViewsTheme:Form:Radio' => ['Form', 'Radio'],
                'ViewsTheme:Form:Checkbox' => ['Form', 'Checkbox'],
                'ViewsTheme:Form:Violation' => ['Form', 'Violation'],
            ],
            [],
            [
                'ViewsTheme:Shipping:Selection' => [
                    'class' => Selection::class,
                    'factory' => fn (): Selection => new Selection(
                        new SalesChannelContextAccessor(new RequestStack()),
                        $this->createStub(CurrencyFormatter::class),
                        $this->createStub(TranslatorInterface::class),
                    ),
                    'template' => ['Shipping', 'Selection'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        self::assertStringContainsString('shipping-method-radio', $shipping);
        self::assertMatchesRegularExpression('/<input\b[^>]*\bshipping-method-input\b/', $shipping);
        self::assertStringContainsString('<strong>Standard</strong>', $shipping);

        $payment = (object) [
            'id' => 'pay-1',
            'translated' => (object) ['name' => 'Invoice', 'description' => ''],
        ];
        $paymentPage = (object) ['paymentMethods' => [$payment]];

        $paymentHtml = $this->renderComponent(
            '<twig:ViewsTheme:Payment:Selection :page="page" selectedId="pay-1" />',
            [
                'page' => $paymentPage,
                'context' => (object) ['paymentMethod' => (object) ['id' => 'pay-1']],
            ],
            [
                'ViewsTheme:Payment:Selection' => ['Payment', 'Selection'],
                'ViewsTheme:Checkout:Method:Form' => ['Checkout', 'Method', 'Form'],
                'ViewsTheme:Form:Selection' => ['Form', 'Selection'],
                'ViewsTheme:Form:Radio' => ['Form', 'Radio'],
                'ViewsTheme:Form:Checkbox' => ['Form', 'Checkbox'],
                'ViewsTheme:Form:Violation' => ['Form', 'Violation'],
            ],
        );

        self::assertStringContainsString('payment-method-radio', $paymentHtml);
        self::assertMatchesRegularExpression('/<input\b[^>]*\bpayment-method-input\b/', $paymentHtml);
        self::assertStringContainsString('<strong>Invoice</strong>', $paymentHtml);
    }

    public function testFinishOrderNumberAndEnhancedConversionsFollowCore(): void
    {
        $page = (object) [
            'order' => (object) [
                'orderCustomer' => (object) ['email' => 'Foo.Bar@gmail.com'],
            ],
        ];
        $analytics = new class {
            public function isActive(): bool
            {
                return true;
            }

            public function isTrackOrders(): bool
            {
                return true;
            }

            public function isEnhancedConversions(): bool
            {
                return true;
            }
        };

        foreach ([[], ['align' => 'center'], ['description' => '']] as $props) {
            $html = $this->finishHeader($page, $analytics, $props);
            $centered = ($props['align'] ?? 'start') === 'center';

            self::assertSame(1, preg_match_all('/<\w+\b[^>]*\bclass="[^"]*\bfinish-ordernumber\b[^"]*"[^>]*>/', $html, $markers));
            self::assertMatchesRegularExpression('/\shidden(?:="[^"]*")?(?=[\s>])/', $markers[0][0]);
            self::assertStringContainsString('data-order-number="10001"', $markers[0][0]);

            self::assertSame(1, preg_match('/<div\b[^>]*\bvi-checkout-success-header\b[^>]*>/', $html, $root));
            self::assertStringNotContainsString('finish-ordernumber', $root[0]);
            self::assertStringNotContainsString('data-order-number', $root[0]);
            self::assertStringContainsString('vi-page-title', $root[0]);
            self::assertSame($centered, str_contains($root[0], 'text-center'));

            self::assertSame(1, preg_match('/<div\b[^>]*\bvi-page-title__items\b[^>]*>/', $html, $items));
            self::assertSame($centered, str_contains($items[0], 'justify-content-center'));
            self::assertStringNotContainsString('user_data', $html);
        }

        $withoutOrderNumber = $this->finishHeader($page, $analytics, ['orderNumber' => '']);
        self::assertStringNotContainsString('finish-ordernumber', $withoutOrderNumber);
        self::assertStringNotContainsString('data-order-number', $withoutOrderNumber);

        $finish = $this->finishPage($page, $analytics);
        self::assertStringContainsString("gtag('set', 'user_data'", $finish);
        self::assertStringContainsString(hash('sha256', 'foobar@gmail.com'), $finish);
        self::assertStringNotContainsString(hash('sha256', 'foo.bar@gmail.com'), $finish);

        $analyticsOff = new class {
            public function isActive(): bool
            {
                return true;
            }

            public function isTrackOrders(): bool
            {
                return true;
            }

            public function isEnhancedConversions(): bool
            {
                return false;
            }
        };

        self::assertStringNotContainsString('user_data', $this->finishPage($page, $analyticsOff));
    }

    public function testProductBoxListingBreadcrumbAndSearchExposeListHooks(): void
    {
        $product = new SalesChannelProductEntity();
        $product->setId('product-1');
        $product->setName('Tee');
        $product->setProductNumber('SW-100');
        $product->setCalculatedPrice(new CalculatedPrice(12.5, 12.5, new CalculatedTaxCollection(), new TaxRuleCollection()));

        $box = $this->renderComponent(
            '<twig:ViewsTheme:Product:Box :product="product" />',
            ['product' => $product],
            $this->stubs(['Product:Cover', 'Product:Box:Header', 'Product:Box:Body', 'Product:Box:Footer']),
            $this->stubTemplate(),
            [
                'ViewsTheme:Product:Box' => [
                    'class' => Box::class,
                    'factory' => fn (): Box => new Box(
                        new SalesChannelContextAccessor(new RequestStack()),
                        $this->configStub(),
                    ),
                    'template' => ['Product', 'Box'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );

        self::assertMatchesRegularExpression('/<div\b[^>]*\bproduct-box\b/', $box);
        self::assertStringContainsString('&quot;sku&quot;:&quot;SW-100&quot;', $box);
        self::assertStringContainsString('&quot;id&quot;:&quot;product-1&quot;', $box);

        $listing = $this->renderComponent(
            '<twig:ViewsTheme:Product:Listing resultsUrl="/listing" />',
            [],
            ['ViewsTheme:Product:Listing:Results' => 'stub.html.twig'] + [],
            ['stub.html.twig' => '<div></div>'],
            [
                'ViewsTheme:Product:Listing' => [
                    'class' => Listing::class,
                    'factory' => fn (): Listing => new Listing(
                        new RequestStack(),
                        $this->configStub(),
                        new SalesChannelContextAccessor(new RequestStack()),
                    ),
                    'template' => ['Product', 'Listing'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
        self::assertMatchesRegularExpression('/<div\b[^>]*\bcms-element-product-listing-wrapper\b/', $listing);

        $crumb = $this->renderComponent(
            '<twig:ViewsTheme:Breadcrumb:Item name="Tea" href="/tea" />',
            [],
            ['ViewsTheme:Breadcrumb:Item' => ['Breadcrumb', 'Item']],
        );
        self::assertMatchesRegularExpression('/<a\b[^>]*\bbreadcrumb-title\b[^>]*>\s*Tea\s*<\/a>/', $crumb);

        $current = $this->renderComponent(
            '<twig:ViewsTheme:Breadcrumb:Item name="Tea" :active="true" />',
            [],
            ['ViewsTheme:Breadcrumb:Item' => ['Breadcrumb', 'Item']],
        );
        self::assertMatchesRegularExpression('/<span\b[^>]*\bbreadcrumb-title\b[^>]*>\s*Tea\s*<\/span>/', $current);

        $search = (string) file_get_contents(\dirname(__DIR__, 6) . '/src/Resources/views/storefront/page/search/search-pagelet.html.twig');
        self::assertStringContainsString('class="header-search-input"', $search);
        self::assertStringContainsString('value="{{ page.searchTerm }}"', $search);
    }

    protected function extendEnvironment(Environment $twig): void
    {
        $twig->addFunction(new TwigFunction('path', static fn (string $name, array $parameters = []): string => '/' . $name));
        $twig->addFilter(new TwigFilter('striptags', static fn (?string $value): string => strip_tags((string) $value)));
        $twig->addFilter(new TwigFilter('sha256', static fn (string $value): string => hash('sha256', $value)));
        $twig->addTest(new TwigTest('float', static fn (mixed $value): bool => \is_float($value)));

        if ($this->twigContext !== null) {
            $twig->addGlobal('context', $this->twigContext);
        }
    }

    private function finishPage(object $page, object $analytics): string
    {
        $source = (string) file_get_contents(\dirname(__DIR__, 6) . '/src/Resources/views/storefront/page/checkout/finish/index.html.twig');
        $source = str_replace(
            "{% sw_extends '@Storefront/storefront/page/checkout/finish/index.html.twig' %}",
            "{% extends 'finish-parent.html.twig' %}",
            $source,
        );

        return $this->renderComponent(
            $source,
            [
                'page' => $page,
                'footer' => [],
                'storefrontAnalytics' => $analytics,
            ],
            $this->stubs(['Page:Header:Minimal', 'Checkout:Success:Page', 'Page:Footer:Minimal']),
            [
                'finish-parent.html.twig' => <<<'TWIG'
                    {% block base_esi_header %}{% endblock %}
                    {% block page_checkout %}{% endblock %}
                    {% block base_esi_footer %}{% endblock %}
                    TWIG,
            ] + $this->stubTemplate(),
        );
    }

    /**
     * @param array<string, string> $props
     */
    private function finishHeader(object $page, object $analytics, array $props = []): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Checkout:Success:Header :page="page" heading="Thanks" {{ ...props }} />',
            [
                'page' => $page,
                'storefrontAnalytics' => $analytics,
                'props' => $props + [
                    'orderNumber' => '10001',
                    'description' => 'Order confirmed',
                    'meta' => ['orderNumber' => ['label' => 'Order']],
                ],
            ],
            ['ViewsTheme:Page:Support' => ['Page', 'Support']],
            [],
            [
                'ViewsTheme:Checkout:Success:Header' => [
                    'class' => Header::class,
                    'factory' => fn (): Header => new Header(
                        $this->createStub(SystemConfigService::class),
                        $this->createStub(TranslatorInterface::class),
                    ),
                    'template' => ['Checkout', 'Success', 'Header'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Page:Title' => [
                    'class' => Title::class,
                    'factory' => static fn (): Title => new Title(),
                    'template' => ['Page', 'Title'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }

    /**
     * @return array<string, string>
     */
    private function stubTemplate(): array
    {
        return ['stub.html.twig' => '<div></div>'];
    }

    /**
     * @param list<string> $names
     *
     * @return array<string, string>
     */
    private function stubs(array $names): array
    {
        $map = [];
        foreach ($names as $name) {
            $map['ViewsTheme:' . $name] = 'stub.html.twig';
        }

        return $map;
    }

    /**
     * @param list<object> $items
     */
    private function cart(array $items): object
    {
        return (object) [
            'lineItems' => $items,
            'shippingCosts' => (object) ['totalPrice' => 4.9],
            'price' => (object) [
                'positionPrice' => 7.5,
                'totalPrice' => 11.9,
                'calculatedTaxes' => (object) ['amount' => 1.9],
            ],
        ];
    }

    /**
     * @param list<string> $categories
     * @param list<object> $options
     */
    private function line(
        string $id,
        ?string $productId,
        ?string $referencedId,
        string $label,
        int $quantity,
        ?float $unitPrice,
        float $totalPrice,
        ?string $productNumber,
        string $brand,
        array $categories,
        array $options = [],
    ): object {
        return (object) [
            'id' => $id,
            'good' => true,
            'productId' => $productId,
            'referencedId' => $referencedId,
            'label' => $label,
            'quantity' => $quantity,
            'price' => (object) [
                'unitPrice' => $unitPrice,
                'totalPrice' => $totalPrice,
            ],
            'payload' => (object) [
                'productNumber' => $productNumber,
                'manufacturerName' => $brand,
                'categoryNames' => $categories,
                'options' => $options,
            ],
        ];
    }

    private function activeAnalytics(): object
    {
        return new class {
            public function isActive(): bool
            {
                return true;
            }
        };
    }

    private function salesContext(): object
    {
        return (object) [
            'currency' => (object) [
                'translated' => (object) ['shortName' => 'EUR'],
            ],
        ];
    }

    private function configStub(): SystemConfigService
    {
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturn(false);

        return $config;
    }
}
