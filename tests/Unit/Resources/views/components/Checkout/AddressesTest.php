<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Checkout;

use Webflare\ViewsTheme\Resources\views\components\Address;
use Webflare\ViewsTheme\Resources\views\components\Address\Format;
use Webflare\ViewsTheme\Resources\views\components\Checkout\Addresses;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Twig\ViUtilities;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\PlatformRequest;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\SalesChannel\SalesChannelContext;
use Shopware\Storefront\Page\Checkout\Confirm\CheckoutConfirmPage;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\ComponentFactory;
use Symfony\UX\TwigComponent\ComponentProperties;
use Symfony\UX\TwigComponent\ComponentRenderer;
use Symfony\UX\TwigComponent\ComponentStack;
use Symfony\UX\TwigComponent\ComponentTemplateFinder;
use Symfony\UX\TwigComponent\Twig\ComponentExtension;
use Symfony\UX\TwigComponent\Twig\ComponentLexer;
use Symfony\UX\TwigComponent\Twig\ComponentRuntime;
use Twig\Environment;
use Twig\Loader\ArrayLoader;
use Twig\Loader\ChainLoader;
use Twig\Loader\FilesystemLoader;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;

final class AddressesTest extends TestCase
{
    public function testContextDefaultsBuildCards(): void
    {
        $shipping = $this->address('ship', $this->country(true));
        $billing = $this->address('bill', $this->country(true));
        $page = new CheckoutConfirmPage();
        $page->setHideShippingAddress(false);

        $component = $this->component($this->context($billing, $shipping));
        $component->page = $page;
        $component->postMount([]);

        self::assertFalse($component->hideShippingAddress);
        self::assertFalse($component->addressesEqual);
        self::assertSame('Shipping', $component->shippingTitle);
        self::assertSame('Billing', $component->billingTitle);
        self::assertSame('Change', $component->changeLabel);
        self::assertSame([
            [
                'nest' => 'shipping',
                'changeNest' => 'shippingChange',
                'title' => 'Shipping',
                'tab' => 'shipping',
                'changeTitle' => 'Change shipping',
                'divided' => false,
                'equal' => false,
                'warn' => false,
                'editHref' => '/account/address/ship',
                'address' => $shipping,
            ],
            [
                'nest' => 'billing',
                'changeNest' => 'billingChange',
                'title' => 'Billing',
                'tab' => 'billing',
                'changeTitle' => 'Change billing',
                'divided' => true,
                'equal' => false,
                'warn' => false,
                'editHref' => '/account/address/bill',
                'address' => $billing,
            ],
        ], $component->cards);
    }

    public function testExplicitOverridesSkipContext(): void
    {
        $contextBilling = $this->address('context-bill', $this->country(true));
        $contextShipping = $this->address('context-ship', $this->country(true));
        $billing = $this->address('custom-bill', $this->country(false));
        $shipping = $this->address('custom-ship', $this->country(false));

        $component = $this->component($this->context($contextBilling, $contextShipping));
        $component->billingAddress = $billing;
        $component->shippingAddress = $shipping;
        $component->hideShippingAddress = false;
        $component->addressesEqual = true;
        $component->showShippingWarning = false;
        $component->shippingTitle = 'Ship';
        $component->billingTitle = 'Bill';
        $component->equalTitle = 'Same';
        $component->equalText = 'Copy';
        $component->changeLabel = 'Edit';
        $component->postMount([]);

        self::assertSame($billing, $component->billingAddress);
        self::assertSame($shipping, $component->shippingAddress);
        self::assertSame('Ship', $component->shippingTitle);
        self::assertSame('Same', $component->equalTitle);
        self::assertSame('Edit', $component->changeLabel);
        self::assertSame('shipping', $component->cards[0]['nest']);
        self::assertFalse($component->cards[0]['warn']);
        self::assertSame($shipping, $component->cards[0]['address']);
        self::assertTrue($component->cards[1]['equal']);
        self::assertNull($component->cards[1]['address']);
        self::assertSame('/account/address/custom-bill', $component->cards[1]['editHref']);
    }

    public function testHiddenShippingOmitsColumnAndDivider(): void
    {
        $address = $this->address('only', $this->country(true));
        $page = new CheckoutConfirmPage();
        $page->setHideShippingAddress(true);

        $component = $this->component($this->context($address, $address));
        $component->page = $page;
        $component->postMount([]);

        self::assertTrue($component->hideShippingAddress);
        self::assertTrue($component->addressesEqual);
        self::assertCount(1, $component->cards);
        self::assertSame('billing', $component->cards[0]['nest']);
        self::assertFalse($component->cards[0]['divided']);
        self::assertFalse($component->cards[0]['equal']);
        self::assertSame($address, $component->cards[0]['address']);
    }

    public function testEqualBillingKeepsShippingAddress(): void
    {
        $address = $this->address('same', $this->country(true));

        $component = $this->component($this->context($address, $address));
        $component->postMount([]);

        self::assertTrue($component->addressesEqual);
        self::assertSame('Same as delivery', $component->equalTitle);
        self::assertSame('Invoices are sent to the delivery address.', $component->equalText);
        self::assertFalse($component->cards[0]['equal']);
        self::assertSame($address, $component->cards[0]['address']);
        self::assertTrue($component->cards[1]['equal']);
        self::assertNull($component->cards[1]['address']);
        self::assertTrue($component->cards[1]['divided']);
    }

    public function testUnavailableCountryWarnsOnShippingOnly(): void
    {
        $shipping = $this->address('ship', $this->country(false));
        $billing = $this->address('bill', $this->country(false));

        $component = $this->component($this->context($billing, $shipping));
        $component->postMount([]);

        self::assertTrue($component->cards[0]['warn']);
        self::assertFalse($component->cards[1]['warn']);
        self::assertSame($shipping, $component->cards[0]['address']);
        self::assertSame($billing, $component->cards[1]['address']);
    }

    public function testMissingAddressSkipsHref(): void
    {
        $component = $this->component(null);
        $component->postMount([]);

        self::assertNull($component->billingAddress);
        self::assertNull($component->shippingAddress);
        self::assertFalse($component->addressesEqual);
        self::assertCount(2, $component->cards);
        self::assertNull($component->cards[0]['editHref']);
        self::assertNull($component->cards[0]['address']);
        self::assertFalse($component->cards[0]['warn']);
        self::assertNull($component->cards[1]['editHref']);
        self::assertNull($component->cards[1]['address']);
    }

    public function testMissingCountryStillKeepsAddress(): void
    {
        $shipping = $this->address('ship');
        $billing = $this->address('bill');

        $component = $this->component($this->context($billing, $shipping));
        $component->postMount([]);

        self::assertSame($shipping, $component->cards[0]['address']);
        self::assertSame('/account/address/ship', $component->cards[0]['editHref']);
        self::assertSame($billing, $component->cards[1]['address']);
        self::assertFalse($component->cards[0]['warn']);
    }

    public function testReadOnlyOrderAddressesIgnoreContextAndOmitChange(): void
    {
        $contextAddress = $this->address('context', $this->country(false));
        $shipping = $this->orderAddress('order-ship', $this->country(false));
        $billing = $this->orderAddress('order-bill', $this->country(false));

        $component = $this->component($this->context($contextAddress, $contextAddress));
        $component->billingAddress = $billing;
        $component->shippingAddress = $shipping;
        $component->hideShippingAddress = false;
        $component->readOnly = true;
        $component->postMount([]);

        self::assertSame($billing, $component->billingAddress);
        self::assertSame($shipping, $component->shippingAddress);
        self::assertFalse($component->addressesEqual);
        self::assertCount(2, $component->cards);
        self::assertFalse($component->cards[0]['warn']);
        self::assertNull($component->cards[0]['editHref']);
        self::assertSame($shipping, $component->cards[0]['address']);
        self::assertNull($component->cards[1]['editHref']);
        self::assertSame($billing, $component->cards[1]['address']);
    }

    public function testReadOnlyEqualOrderAddressesCollapseBilling(): void
    {
        $address = $this->orderAddress('same');

        $component = $this->component(null);
        $component->billingAddress = $address;
        $component->shippingAddress = $address;
        $component->hideShippingAddress = false;
        $component->readOnly = true;
        $component->postMount([]);

        self::assertTrue($component->addressesEqual);
        self::assertTrue($component->cards[1]['equal']);
        self::assertNull($component->cards[1]['address']);
        self::assertSame($address, $component->cards[0]['address']);
    }

    public function testRenderStylesFormattedAddressLinesViaFormatNestAndKeepsEqualOverride(): void
    {
        $country = $this->country(true);
        $country->setName('Germany');
        $country->setTranslated([
            'name' => 'Germany',
            'addressFormat' => [
                ['address/title', 'address/first_name', 'address/last_name'],
                ['address/street'],
                ['address/zipcode', 'address/city'],
                ['address/country'],
            ],
        ]);

        $shipping = $this->address('ship', $country);
        $shipping->setTitle('Dr.');
        $shipping->setFirstName('Max');
        $shipping->setLastName('Mustermann');
        $shipping->setStreet('Main St 1');
        $shipping->setZipcode('10115');
        $shipping->setCity('Berlin');

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Checkout:Addresses :billingAddress="shipping" :shippingAddress="shipping" :readOnly="true" />',
            ['shipping' => $shipping],
        );

        self::assertStringContainsString('class="vi-address-format d-flex flex-column"', $html);
        self::assertStringContainsString(
            'class="vi-address-format__line d-block vi-checkout-addresses__name fw-semibold text-body mb-0">Dr. Max Mustermann</span>',
            $html,
        );
        self::assertStringContainsString(
            'class="vi-address-format__line d-block vi-checkout-addresses__line fs-6 fw-normal mb-0">Main St 1</span>',
            $html,
        );
        self::assertStringContainsString(
            'class="vi-address-format__line d-block vi-checkout-addresses__line fs-6 fw-normal mb-0">10115 Berlin</span>',
            $html,
        );
        self::assertStringContainsString('Same as delivery', $html);
        self::assertStringContainsString('Invoices are sent to the delivery address.', $html);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderWithComponents(string $template, array $context = []): string
    {
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $stubs = [
            'entry.html.twig' => $template,
            'stub/Noop.html.twig' => '',
        ];

        $twig = new Environment(new ChainLoader([new ArrayLoader($stubs), $fsLoader]));
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Checkout:Addresses' => fn (): Addresses => $this->component(null),
            'ViewsTheme:Address' => static fn (): Address => new Address(),
            'ViewsTheme:Address:Format' => static fn (): Format => new Format(),
        ]);

        $map = [
            'ViewsTheme:Checkout:Addresses' => [
                'key' => 'ViewsTheme:Checkout:Addresses',
                'service_id' => Addresses::class,
                'class' => Addresses::class,
                'template' => '@ViewsTheme/components/Checkout/Addresses.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Address' => [
                'key' => 'ViewsTheme:Address',
                'service_id' => Address::class,
                'class' => Address::class,
                'template' => '@ViewsTheme/components/Address.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Address:Format' => [
                'key' => 'ViewsTheme:Address:Format',
                'service_id' => Format::class,
                'class' => Format::class,
                'template' => '@ViewsTheme/components/Address/Format.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Address:Manager:Action' => ['key' => 'ViewsTheme:Address:Manager:Action', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Alert' => ['key' => 'ViewsTheme:Alert', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
        ];

        $factory = new ComponentFactory(
            new ComponentTemplateFinder($twig, ''),
            $components,
            new PropertyAccessor(),
            new EventDispatcher(),
            $map,
            [],
            $twig,
        );
        $renderer = new ComponentRenderer(
            $twig,
            new EventDispatcher(),
            $factory,
            new ComponentProperties(new PropertyAccessor()),
            $stack,
        );
        $twig->addExtension(new ComponentExtension());
        $twig->addExtension(new ViUtilities($stack, $factory));
        $twig->addRuntimeLoader(new FactoryRuntimeLoader([
            ComponentRuntime::class => static fn (): ComponentRuntime => new ComponentRuntime($renderer, new ServiceLocator([])),
        ]));

        return $twig->render('entry.html.twig', $context);
    }

    private function component(?SalesChannelContext $context): Addresses
    {
        $stack = new RequestStack();
        if ($context !== null) {
            $request = new Request();
            $request->attributes->set(PlatformRequest::ATTRIBUTE_SALES_CHANNEL_CONTEXT_OBJECT, $context);
            $stack->push($request);
        }

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(static fn (string $id): string => match ($id) {
            'viewsTheme.checkout.confirmShippingTitle' => 'Shipping',
            'viewsTheme.checkout.confirmBillingTitle' => 'Billing',
            'viewsTheme.checkout.confirmAddressEqualTitle' => 'Same as delivery',
            'viewsTheme.checkout.confirmAddressEqualText' => 'Invoices are sent to the delivery address.',
            'viewsTheme.checkout.confirmAddressChange' => 'Change',
            'account.overviewChangeShipping' => '<b>Change shipping</b>',
            'account.overviewChangeBilling' => 'Change billing',
            default => $id,
        });

        $urls = $this->createStub(UrlGeneratorInterface::class);
        $urls->method('generate')->willReturnCallback(
            static fn (string $name, array $parameters = []): string => '/account/address/' . ($parameters['addressId'] ?? ''),
        );

        return new Addresses(
            new SalesChannelContextAccessor($stack),
            $translator,
            $urls,
        );
    }

    private function context(CustomerAddressEntity $billing, CustomerAddressEntity $shipping): SalesChannelContext
    {
        $customer = new CustomerEntity();
        $customer->setActiveBillingAddress($billing);
        $customer->setActiveShippingAddress($shipping);

        $context = $this->createStub(SalesChannelContext::class);
        $context->method('getCustomer')->willReturn($customer);

        return $context;
    }

    private function address(string $id, ?CountryEntity $country = null): CustomerAddressEntity
    {
        $address = new CustomerAddressEntity();
        $address->setId($id);
        if ($country !== null) {
            $address->setCountry($country);
        }

        return $address;
    }

    private function orderAddress(string $id, ?CountryEntity $country = null): OrderAddressEntity
    {
        $address = new OrderAddressEntity();
        $address->setId($id);
        if ($country !== null) {
            $address->setCountry($country);
        }

        return $address;
    }

    private function country(bool $shippingAvailable): CountryEntity
    {
        $country = new CountryEntity();
        $country->setId('country');
        $country->setShippingAvailable($shippingAvailable);

        return $country;
    }
}
