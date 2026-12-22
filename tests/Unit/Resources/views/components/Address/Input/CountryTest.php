<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use Shopware\Core\System\Country\CountryCollection;
use Shopware\Core\System\Country\CountryEntity;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Country;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class CountryTest extends ComponentRenderTestCase
{
    public function testBuildOptionsPopulatesPostalCodeAndVatPatternsLikeCore(): void
    {
        $germany = $this->createCountry(
            id: 'de',
            name: 'Germany',
            postalCodeRequired: true,
            defaultPostalCodePattern: '^[0-9]{5}$',
            checkPostalCodePattern: true,
            checkAdvancedPostalCodePattern: false,
            advancedPostalCodePattern: '^[A-Z]{2}$',
            vatIdRequired: false,
            vatIdPattern: '^DE[0-9]{9}$',
            checkVatIdPattern: true,
        );
        $netherlands = $this->createCountry(
            id: 'nl',
            name: 'Netherlands',
            postalCodeRequired: true,
            defaultPostalCodePattern: '^[0-9]{4}$',
            checkPostalCodePattern: false,
            checkAdvancedPostalCodePattern: true,
            advancedPostalCodePattern: '^[0-9]{4}\s?[A-Z]{2}$',
            vatIdRequired: true,
            vatIdPattern: '^NL[0-9]{9}B[0-9]{2}$',
            checkVatIdPattern: false,
        );
        $ireland = $this->createCountry(
            id: 'ie',
            name: 'Ireland',
            postalCodeRequired: false,
            defaultPostalCodePattern: null,
            checkPostalCodePattern: false,
            checkAdvancedPostalCodePattern: false,
            advancedPostalCodePattern: null,
            vatIdRequired: false,
            vatIdPattern: null,
            checkVatIdPattern: false,
        );

        $component = $this->createComponent();
        $component->countries = new CountryCollection([$germany, $netherlands, $ireland]);
        $component->data = ['countryId' => 'de'];
        $component->postMount([]);

        self::assertCount(3, $component->options);

        self::assertSame('^[0-9]{5}$', $component->options[0]['zipPattern']);
        self::assertTrue($component->options[0]['checkZipPattern']);
        self::assertSame('^DE[0-9]{9}$', $component->options[0]['vatPattern']);
        self::assertTrue($component->options[0]['checkVatPattern']);

        self::assertSame('^[0-9]{4}\s?[A-Z]{2}$', $component->options[1]['zipPattern']);
        self::assertTrue($component->options[1]['checkZipPattern']);
        self::assertSame('^NL[0-9]{9}B[0-9]{2}$', $component->options[1]['vatPattern']);
        self::assertFalse($component->options[1]['checkVatPattern']);

        self::assertNull($component->options[2]['zipPattern']);
        self::assertFalse($component->options[2]['checkZipPattern']);
        self::assertNull($component->options[2]['vatPattern']);
        self::assertFalse($component->options[2]['checkVatPattern']);
    }

    public function testTemplateRendersPatternDataAttributesOnCountryOptionsOnly(): void
    {
        $germany = $this->createCountry(
            id: 'de',
            name: 'Germany',
            postalCodeRequired: true,
            defaultPostalCodePattern: '^[0-9]{5}$',
            checkPostalCodePattern: true,
            checkAdvancedPostalCodePattern: false,
            advancedPostalCodePattern: null,
            vatIdRequired: false,
            vatIdPattern: '^DE[0-9]{9}$',
            checkVatIdPattern: true,
        );
        $ireland = $this->createCountry(
            id: 'ie',
            name: 'Ireland',
            postalCodeRequired: false,
            defaultPostalCodePattern: null,
            checkPostalCodePattern: false,
            checkAdvancedPostalCodePattern: false,
            advancedPostalCodePattern: null,
            vatIdRequired: false,
            vatIdPattern: null,
            checkVatIdPattern: false,
        );

        $html = $this->renderCountry(new CountryCollection([$germany, $ireland]));

        self::assertStringContainsString('data-zipcode-pattern="^[0-9]{5}$"', $html);
        self::assertStringContainsString('data-check-zipcode-pattern="true"', $html);
        self::assertStringContainsString('data-vat-id-pattern="^DE[0-9]{9}$"', $html);
        self::assertStringContainsString('data-check-vat-id-pattern="true"', $html);

        self::assertStringContainsString('data-zipcode-pattern=""', $html);
        self::assertStringContainsString('data-check-zipcode-pattern="false"', $html);
        self::assertStringContainsString('data-vat-id-pattern=""', $html);
        self::assertStringContainsString('data-check-vat-id-pattern="false"', $html);

        self::assertMatchesRegularExpression('/<option\s+value=""\s+disabled="disabled"\s+selected="selected"\s*>/s', $html);
    }

    private function createCountry(
        string $id,
        string $name,
        bool $postalCodeRequired,
        ?string $defaultPostalCodePattern,
        bool $checkPostalCodePattern,
        bool $checkAdvancedPostalCodePattern,
        ?string $advancedPostalCodePattern,
        bool $vatIdRequired,
        ?string $vatIdPattern,
        bool $checkVatIdPattern,
    ): CountryEntity {
        $country = new CountryEntity();
        $country->setId($id);
        $country->setName($name);
        $country->setShippingAvailable(true);
        $country->setPostalCodeRequired($postalCodeRequired);
        $country->setDefaultPostalCodePattern($defaultPostalCodePattern);
        $country->setCheckPostalCodePattern($checkPostalCodePattern);
        $country->setCheckAdvancedPostalCodePattern($checkAdvancedPostalCodePattern);
        $country->setAdvancedPostalCodePattern($advancedPostalCodePattern);
        $country->setForceStateInRegistration(false);
        $country->setDisplayStateInRegistration(false);
        $country->setVatIdRequired($vatIdRequired);
        $country->setVatIdPattern($vatIdPattern);
        $country->setCheckVatIdPattern($checkVatIdPattern);

        return $country;
    }

    private function createComponent(): Country
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return new Country(
            new SalesChannelContextAccessor(new RequestStack()),
            $translator,
            new RequestStack(),
        );
    }

    private function renderCountry(CountryCollection $countries): string
    {
        return $this->renderComponent(
            '<twig:ViewsTheme:Address:Input:Country :countries="countries" prefix="address" />',
            ['countries' => $countries],
            [
                'ViewsTheme:Grid' => 'stub/Grid.html.twig',
                'ViewsTheme:Form:Select' => 'stub/FormSelect.html.twig',
            ],
            templates: [
                'stub/Grid.html.twig' => '<div>{% block content %}{% endblock %}</div>',
                'stub/FormSelect.html.twig' => '{% props name = "", options = [] %}<select name="{{ name }}">{% block options %}{% endblock %}</select>',
            ],
            classComponents: [
                'ViewsTheme:Address:Input:Country' => [
                    'class' => Country::class,
                    'factory' => $this->createComponent(...),
                    'template' => ['Address', 'Input', 'Country'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }
}
