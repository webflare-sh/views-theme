<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Manager;

use Webflare\ViewsTheme\Resources\views\components\Address;
use Webflare\ViewsTheme\Resources\views\components\Address\Format;
use Webflare\ViewsTheme\Resources\views\components\Address\Manager\Item;
use Webflare\ViewsTheme\Twig\ViUtilities;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\System\Country\Aggregate\CountryState\CountryStateEntity;
use Shopware\Core\System\Country\CountryEntity;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\PropertyAccess\PropertyAccessor;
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

final class ItemTest extends TestCase
{
    public function testPersonAndCompanyBuildLinesAndDefault(): void
    {
        $country = $this->country('Germany', true);
        $country->setTranslated(['name' => 'Deutschland']);

        $address = $this->address('addr-1', $country);
        $address->setFirstName('  Jane ');
        $address->setLastName(' Doe ');
        $address->setCompany('  Acme GmbH  ');
        $address->setStreet('  Main St  ');
        $address->setAdditionalAddressLine1('  Floor 2  ');
        $address->setAdditionalAddressLine2('   ');
        $address->setZipcode(' 10115 ');
        $address->setCity(' Berlin ');

        $component = $this->mount($address, 'shipping', 'addr-1');

        self::assertSame('addr-1', $component->addressId);
        self::assertSame('vi-address-shipping-addr-1', $component->radioId);
        self::assertSame('Jane Doe', $component->name);
        self::assertTrue($component->showCompany);
        self::assertSame('Acme GmbH', $component->company);
        self::assertSame('Floor 2', $component->extra1);
        self::assertSame('', $component->extra2);
        self::assertSame('Main St', $component->street);
        self::assertSame('10115 Berlin, Deutschland', $component->cityLine);
        self::assertSame('Main St, 10115 Berlin', $component->summary);
        self::assertTrue($component->isDefault);
        self::assertFalse($component->shippingBlocked);
    }

    public function testCompanyOnlyOmitsCompanyLineAndFallsBackToCountryName(): void
    {
        $address = $this->address('addr-2', $this->country('Germany', true));
        $address->setFirstName(' ');
        $address->setLastName(' ');
        $address->setCompany('Acme');
        $address->setStreet('');
        $address->setZipcode('10115');
        $address->setCity('Berlin');

        $component = $this->mount($address, 'shipping', null);

        self::assertSame('Acme', $component->name);
        self::assertFalse($component->showCompany);
        self::assertSame('Acme', $component->company);
        self::assertSame('10115 Berlin, Germany', $component->cityLine);
        self::assertSame('10115 Berlin', $component->summary);
        self::assertFalse($component->isDefault);
    }

    public function testEmptyDefaultIdIsNotDefault(): void
    {
        $address = $this->address('addr-3', $this->country('Germany', true));
        $component = $this->mount($address, 'billing', '');

        self::assertFalse($component->isDefault);
        self::assertSame('vi-address-billing-addr-3', $component->radioId);
    }

    public function testShippingBlockDependsOnTypeAndCountry(): void
    {
        $blocked = $this->mount($this->address('addr-4', $this->country('Germany', false)), 'shipping', null);
        self::assertTrue($blocked->shippingBlocked);

        $billing = $this->mount($this->address('addr-4', $this->country('Germany', false)), 'billing', null);
        self::assertFalse($billing->shippingBlocked);

        $missing = $this->mount($this->address('addr-5', null), 'shipping', null);
        self::assertTrue($missing->shippingBlocked);
        self::assertSame('10115 Berlin', $missing->cityLine);
        self::assertSame('Main St, 10115 Berlin', $missing->summary);
    }

    public function testNonEntityAddressStaysBlank(): void
    {
        $component = new Item();
        $component->address = ['id' => 'nope'];
        $component->type = 'shipping';
        $component->postMount([]);

        self::assertSame('', $component->addressId);
        self::assertSame('', $component->radioId);
        self::assertSame('', $component->name);
        self::assertSame('', $component->cityLine);
        self::assertSame('', $component->summary);
        self::assertFalse($component->showCompany);
        self::assertFalse($component->isDefault);
        self::assertFalse($component->shippingBlocked);
    }

    public function testItemAndHeroRenderThroughAddressFormat(): void
    {
        $country = $this->country('United States', true);
        $country->setTranslated([
            'name' => 'United States',
            'addressFormat' => [
                ['address/first_name', 'address/last_name'],
                ['address/street'],
                ['address/city', 'symbol/comma', 'address/country_state', 'address/zipcode'],
                ['address/country'],
            ],
        ]);

        $state = new CountryStateEntity();
        $state->setId('state-1');
        $state->setName('California');
        $state->setTranslated(['name' => 'CA']);

        $address = $this->address('addr-us', $country);
        $address->setCity('Los Angeles');
        $address->setZipcode('90001');
        $address->setCountryState($state);

        $itemHtml = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Manager:Item :address="address" type="shipping" defaultId="addr-us" />',
            ['address' => $address],
        );

        self::assertStringContainsString('vi-address-format d-flex flex-column', $itemHtml);
        self::assertStringContainsString('class="vi-address-format__line d-block fs-5 fw-semibold text-body">Jane Doe</span>', $itemHtml);
        self::assertStringContainsString('class="vi-address-format__line d-block fs-6 text-muted">Los Angeles,  CA<br> 90001</span>', $itemHtml);
        self::assertStringContainsString('class="vi-address-format__line d-block fs-6 text-muted">United States</span>', $itemHtml);

        $heroHtml = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Manager:Item:Hero :address="address" type="shipping" defaultId="addr-us" />',
            ['address' => $address],
        );

        self::assertStringContainsString('vi-address-format d-flex flex-column vi-address-manager-item-hero__lines', $heroHtml);
        self::assertStringContainsString('vi-address-manager-item-hero__name', $heroHtml);
        self::assertStringContainsString('>Jane Doe</span>', $heroHtml);
        self::assertStringContainsString('>Los Angeles,  CA<br> 90001</span>', $heroHtml);
        self::assertStringContainsString('>United States</span>', $heroHtml);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderWithComponents(string $template, array $context = []): string
    {
        $viewsDir = \dirname(__DIR__, 7) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $stubs = [
            'entry.html.twig' => $template,
            'stub/Noop.html.twig' => '',
            'stub/FormRadio.html.twig' => '{% props id = "", name = null, label = null, description = null %}<label><input type="radio" id="{{ id }}" name="{{ name }}"><span>{% block label %}{{ label }}{% endblock %}{% block description %}{{ description }}{% endblock %}</span></label>',
        ];

        $twig = new Environment(new ChainLoader([new ArrayLoader($stubs), $fsLoader]));
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Address:Manager:Item' => static fn (): Item => new Item(),
            'ViewsTheme:Address' => static fn (): Address => new Address(),
            'ViewsTheme:Address:Format' => static fn (): Format => new Format(),
        ]);

        $map = [
            'ViewsTheme:Address:Manager:Item' => [
                'key' => 'ViewsTheme:Address:Manager:Item',
                'service_id' => Item::class,
                'class' => Item::class,
                'template' => '@ViewsTheme/components/Address/Manager/Item.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Address:Manager:Item:Hero' => [
                'key' => 'ViewsTheme:Address:Manager:Item:Hero',
                'template' => '@ViewsTheme/components/Address/Manager/Item/Hero.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Form:Selection' => [
                'key' => 'ViewsTheme:Form:Selection',
                'template' => '@ViewsTheme/components/Form/Selection.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Form:Radio' => [
                'key' => 'ViewsTheme:Form:Radio',
                'template' => 'stub/FormRadio.html.twig',
                'anonymous' => true,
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
            'ViewsTheme:Badge' => ['key' => 'ViewsTheme:Badge', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Alert' => ['key' => 'ViewsTheme:Alert', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Manager:Default' => ['key' => 'ViewsTheme:Address:Manager:Default', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Manager:Edit' => ['key' => 'ViewsTheme:Address:Manager:Edit', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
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

    private function mount(CustomerAddressEntity $address, string $type, ?string $defaultId): Item
    {
        $component = new Item();
        $component->address = $address;
        $component->type = $type;
        $component->defaultId = $defaultId;
        $component->postMount([]);

        return $component;
    }

    private function address(string $id, ?CountryEntity $country): CustomerAddressEntity
    {
        $address = new CustomerAddressEntity();
        $address->setId($id);
        $address->setFirstName('Jane');
        $address->setLastName('Doe');
        $address->setStreet('Main St');
        $address->setZipcode('10115');
        $address->setCity('Berlin');
        if ($country !== null) {
            $address->setCountry($country);
        }

        return $address;
    }

    private function country(string $name, bool $shippingAvailable): CountryEntity
    {
        $country = new CountryEntity();
        $country->setId('country');
        $country->setName($name);
        $country->setShippingAvailable($shippingAvailable);

        return $country;
    }
}
