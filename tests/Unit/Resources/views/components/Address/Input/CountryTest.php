<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use PHPUnit\Framework\TestCase;
use Shopware\Core\System\Country\CountryCollection;
use Shopware\Core\System\Country\CountryEntity;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\ComponentAttributes;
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
use Twig\Runtime\EscaperRuntime;
use Twig\RuntimeLoader\FactoryRuntimeLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Country;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Twig\ViUtilities;

final class CountryTest extends TestCase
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
        $viewsDir = \dirname(__DIR__, 7) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $stubs = [
            'entry.html.twig' => '<twig:ViewsTheme:Address:Input:Country :countries="countries" prefix="address" />',
            'stub/Grid.html.twig' => '<div>{% block content %}{% endblock %}</div>',
            'stub/FormSelect.html.twig' => '{% props name = "", options = [] %}<select name="{{ name }}">{% block options %}{% endblock %}</select>',
        ];

        $twig = new Environment(new ChainLoader([new ArrayLoader($stubs), $fsLoader]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));
        $twig->addFunction(new TwigFunction('path', static fn (string $name): string => '/' . $name));

        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Address:Input:Country' => static fn (): Country => new Country(
                new SalesChannelContextAccessor(new RequestStack()),
                $translator,
                new RequestStack(),
            ),
        ]);

        $map = [
            'ViewsTheme:Address:Input:Country' => [
                'key' => 'ViewsTheme:Address:Input:Country',
                'service_id' => Country::class,
                'class' => Country::class,
                'template' => '@ViewsTheme/components/Address/Input/Country.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Grid' => ['key' => 'ViewsTheme:Grid', 'template' => 'stub/Grid.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Select' => ['key' => 'ViewsTheme:Form:Select', 'template' => 'stub/FormSelect.html.twig', 'anonymous' => true],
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

        return $twig->render('entry.html.twig', ['countries' => $countries]);
    }
}
