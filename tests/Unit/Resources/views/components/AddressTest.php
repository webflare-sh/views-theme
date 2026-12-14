<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components;

use Webflare\ViewsTheme\Resources\views\components\Address;
use Webflare\ViewsTheme\Resources\views\components\Address\Format;
use Webflare\ViewsTheme\Twig\ViUtilities;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Order\Aggregate\OrderAddress\OrderAddressEntity;
use Shopware\Core\System\Country\Aggregate\CountryState\CountryStateEntity;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\Salutation\SalutationEntity;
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

final class AddressTest extends TestCase
{
    public function testCustomerAddressMapsEachField(): void
    {
        $component = new Address();
        $component->address = $this->customerAddress();
        $component->postMount([]);

        self::assertSame('Frau', $component->salutation);
        self::assertSame('Dr.', $component->title);
        self::assertSame('Frau Juthamas Wisetsuk', $component->fullName);
        self::assertSame('Acme', $component->company);
        self::assertSame('Sales', $component->department);
        self::assertSame('teststrasse 21', $component->street);
        self::assertSame('Floor 2', $component->additionalLine1);
        self::assertSame('Door 4', $component->additionalLine2);
        self::assertSame('0000', $component->zipcode);
        self::assertSame('testort', $component->city);
        self::assertSame('Zürich', $component->countryState);
        self::assertSame('Switzerland', $component->country);
        self::assertSame('+41 00 000 00 00', $component->phone);
        self::assertFalse($component->showWarning);
    }

    public function testOrderAddressMapsEachField(): void
    {
        $address = new OrderAddressEntity();
        $address->setId('order');
        $address->setFirstName('Robert');
        $address->setLastName('Bisovski');
        $address->setStreet('teststrasse 21');
        $address->setZipcode('0000');
        $address->setCity('testort');
        $address->setCountry($this->country('Switzerland', true));

        $component = new Address();
        $component->address = $address;
        $component->postMount([]);

        self::assertSame('', $component->salutation);
        self::assertSame('', $component->title);
        self::assertSame('Robert Bisovski', $component->fullName);
        self::assertSame('', $component->company);
        self::assertSame('', $component->department);
        self::assertSame('teststrasse 21', $component->street);
        self::assertSame('', $component->additionalLine1);
        self::assertSame('', $component->additionalLine2);
        self::assertSame('0000', $component->zipcode);
        self::assertSame('testort', $component->city);
        self::assertSame('', $component->countryState);
        self::assertSame('Switzerland', $component->country);
        self::assertSame('', $component->phone);
        self::assertFalse($component->showWarning);
    }

    public function testTranslatedLabelsWinOverEntityNames(): void
    {
        $salutation = new SalutationEntity();
        $salutation->setId('salutation');
        $salutation->setDisplayName('Mrs.');
        $salutation->setTranslated(['displayName' => 'Frau']);

        $state = new CountryStateEntity();
        $state->setId('state');
        $state->setName('Zurich');
        $state->setTranslated(['name' => 'Zürich']);

        $country = new CountryEntity();
        $country->setId('country');
        $country->setName('Schweiz');
        $country->setShippingAvailable(true);
        $country->setTranslated(['name' => 'Switzerland']);

        $address = $this->customerAddress();
        $address->setSalutation($salutation);
        $address->setCountryState($state);
        $address->setCountry($country);

        $component = new Address();
        $component->address = $address;
        $component->postMount([]);

        self::assertSame('Frau', $component->salutation);
        self::assertSame('Zürich', $component->countryState);
        self::assertSame('Switzerland', $component->country);
    }

    public function testNamesFallBackWhenTranslationIsMissing(): void
    {
        $salutation = new SalutationEntity();
        $salutation->setId('salutation');
        $salutation->setDisplayName('Mrs.');

        $state = new CountryStateEntity();
        $state->setId('state');
        $state->setName('Zurich');

        $country = new CountryEntity();
        $country->setId('country');
        $country->setName('Switzerland');
        $country->setShippingAvailable(true);

        $address = $this->customerAddress();
        $address->setSalutation($salutation);
        $address->setCountryState($state);
        $address->setCountry($country);

        $component = new Address();
        $component->address = $address;
        $component->postMount([]);

        self::assertSame('Mrs.', $component->salutation);
        self::assertSame('Mrs. Juthamas Wisetsuk', $component->fullName);
        self::assertSame('Zurich', $component->countryState);
        self::assertSame('Switzerland', $component->country);
    }

    public function testWarningWhenShippingIsUnavailable(): void
    {
        $address = $this->customerAddress();
        $address->setCountry($this->country('Switzerland', false));

        $component = new Address();
        $component->address = $address;
        $component->showShippingWarning = true;
        $component->postMount([]);

        self::assertTrue($component->showWarning);
        self::assertSame('Switzerland', $component->country);
    }

    public function testWarningWhenCountryIsMissing(): void
    {
        $address = new CustomerAddressEntity();
        $address->setId('bare');
        $address->setFirstName('Juthamas');
        $address->setLastName('Wisetsuk');
        $address->setStreet('teststrasse 21');
        $address->setCity('testort');

        $component = new Address();
        $component->address = $address;
        $component->showShippingWarning = true;
        $component->postMount([]);

        self::assertTrue($component->showWarning);
        self::assertSame('', $component->country);
        self::assertSame('', $component->company);
    }

    public function testWarningStaysOffWhenTheFlagIsOff(): void
    {
        $address = $this->customerAddress();
        $address->setCountry($this->country('Switzerland', false));

        $component = new Address();
        $component->address = $address;
        $component->postMount([]);

        self::assertFalse($component->showWarning);
    }

    public function testNotSpecifiedSalutationIsLeftOffTheName(): void
    {
        $salutation = new SalutationEntity();
        $salutation->setId('salutation');
        $salutation->setSalutationKey('not_specified');
        $salutation->setDisplayName('Not specified');

        $address = $this->customerAddress();
        $address->setSalutation($salutation);

        $component = new Address();
        $component->address = $address;
        $component->postMount([]);

        self::assertSame('', $component->salutation);
        self::assertSame('Juthamas Wisetsuk', $component->fullName);
    }

    public function testMissingAddressClearsFields(): void
    {
        $component = new Address();
        $component->showShippingWarning = true;
        $component->postMount([]);

        self::assertTrue($component->showWarning);
        self::assertSame('', $component->fullName);
        self::assertSame('', $component->street);
        self::assertSame('', $component->country);
    }

    public function testTemplateDelegatesToAddressFormatAndFollowsCountryFormat(): void
    {
        $address = $this->customerAddress();
        $address->setCompany('');
        $address->setDepartment('');
        $address->setAdditionalAddressLine1('');
        $address->setAdditionalAddressLine2('');

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address :address="address" />',
            ['address' => $address],
        );

        self::assertStringContainsString('class="vi-address d-flex flex-column"', $html);
        self::assertStringContainsString('class="vi-address-format d-flex flex-column"', $html);
        // Default format omits salutation, title, countryState, phone
        self::assertStringContainsString('>Juthamas Wisetsuk</span>', $html);
        self::assertStringContainsString('>teststrasse 21</span>', $html);
        self::assertStringContainsString('>0000 testort</span>', $html);
        self::assertStringContainsString('>Switzerland</span>', $html);
        self::assertStringNotContainsString('Frau', $html);
        self::assertStringNotContainsString('Dr.', $html);
        self::assertStringNotContainsString('Zürich', $html);
    }

    public function testTemplateForwardsFieldBlocksAndFormatNestCva(): void
    {
        $address = $this->customerAddress();
        $country = $this->country('Switzerland', true);
        $country->setTranslated([
            'name' => 'Switzerland',
            'addressFormat' => [
                ['address/salutation', 'address/first_name', 'address/last_name'],
                ['address/street'],
                ['address/zipcode', 'address/city'],
            ],
        ]);
        $address->setCountry($country);

        $html = $this->renderWithComponents(
            <<<'TWIG'
            <twig:ViewsTheme:Address
                :address="address"
                format:class="extra-format"
                :format:cva="{ line: { variants: { first: { true: 'first-cls', false: 'body-cls' } } } }"
            >
                <twig:block name="street"><strong>{{ segment.value }}</strong></twig:block>
                <twig:block name="city"><mark>{{ segment.value }}</mark></twig:block>
            </twig:ViewsTheme:Address>
            TWIG,
            ['address' => $address],
        );

        self::assertStringContainsString('class="vi-address-format d-flex flex-column extra-format"', $html);
        self::assertStringContainsString('class="vi-address-format__line d-block first-cls">Frau Juthamas Wisetsuk</span>', $html);
        self::assertStringContainsString('class="vi-address-format__line d-block body-cls"><strong>teststrasse 21</strong></span>', $html);
        self::assertStringContainsString('class="vi-address-format__line d-block body-cls">0000 <mark>testort</mark></span>', $html);
    }

    public function testTemplateForwardsAdditionalLineBlockOverride(): void
    {
        $address = $this->customerAddress();

        $html = $this->renderWithComponents(
            <<<'TWIG'
            <twig:ViewsTheme:Address :address="address">
                <twig:block name="additionalLine1"><em>{{ segment.additionalLine1 }}</em></twig:block>
            </twig:ViewsTheme:Address>
            TWIG,
            ['address' => $address],
        );

        self::assertStringContainsString('teststrasse 21<br><em>Floor 2</em><br>Door 4', $html);
    }

    public function testTemplateKeepsWarningAlertContentOverrideAndNullAddressGuard(): void
    {
        $address = $this->customerAddress();
        $address->setCountry($this->country('Switzerland', false));

        $warningHtml = $this->renderWithComponents(
            '<twig:ViewsTheme:Address :address="address" :showShippingWarning="true" />',
            ['address' => $address],
        );
        self::assertStringContainsString('data-alert="warning">address.countryNoShippingAlert</div>', $warningHtml);

        $overrideHtml = $this->renderWithComponents(
            '<twig:ViewsTheme:Address><twig:block name="content"><p>Same as delivery</p></twig:block></twig:ViewsTheme:Address>',
        );
        self::assertStringContainsString('<p>Same as delivery</p>', $overrideHtml);
        self::assertStringNotContainsString('vi-address-format', $overrideHtml);

        $nullHtml = $this->renderWithComponents('<twig:ViewsTheme:Address :address="null" />');
        self::assertStringNotContainsString('vi-address-format', $nullHtml);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderWithComponents(string $template, array $context = []): string
    {
        $viewsDir = \dirname(__DIR__, 5) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $stubs = [
            'entry.html.twig' => $template,
            'stub/Alert.html.twig' => '{% props type = "info", content = "" %}<div data-alert="{{ type }}">{{ content }}</div>',
        ];

        $twig = new Environment(new ChainLoader([new ArrayLoader($stubs), $fsLoader]));
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Address' => static fn (): Address => new Address(),
            'ViewsTheme:Address:Format' => static fn (): Format => new Format(),
        ]);

        $map = [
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
            'ViewsTheme:Alert' => [
                'key' => 'ViewsTheme:Alert',
                'template' => 'stub/Alert.html.twig',
                'anonymous' => true,
            ],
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

    private function customerAddress(): CustomerAddressEntity
    {
        $address = new CustomerAddressEntity();
        $address->setId('customer');
        $address->setFirstName('Juthamas');
        $address->setLastName('Wisetsuk');
        $address->setTitle('Dr.');
        $address->setCompany('Acme');
        $address->setDepartment('Sales');
        $address->setStreet('teststrasse 21');
        $address->setAdditionalAddressLine1('Floor 2');
        $address->setAdditionalAddressLine2('Door 4');
        $address->setZipcode('0000');
        $address->setCity('testort');
        $address->setPhoneNumber('+41 00 000 00 00');

        $salutation = new SalutationEntity();
        $salutation->setId('salutation');
        $salutation->setDisplayName('Mrs.');
        $salutation->setTranslated(['displayName' => 'Frau']);
        $address->setSalutation($salutation);

        $state = new CountryStateEntity();
        $state->setId('state');
        $state->setName('Zurich');
        $state->setTranslated(['name' => 'Zürich']);
        $address->setCountryState($state);

        $address->setCountry($this->country('Switzerland', true));

        return $address;
    }

    private function country(string $name, bool $shippingAvailable): CountryEntity
    {
        $country = new CountryEntity();
        $country->setId('country');
        $country->setName($name);
        $country->setShippingAvailable($shippingAvailable);
        $country->setTranslated(['name' => $name]);

        return $country;
    }
}
