<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address;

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
use Webflare\ViewsTheme\Resources\views\components\Address\Format;
use Webflare\ViewsTheme\Twig\ViUtilities;

final class FormatTest extends TestCase
{
    public function testNullAddressProducesNoLines(): void
    {
        $component = new Format();
        $component->postMount([]);

        self::assertSame([], $component->lines);
    }

    public function testMissingFormatFallsBackToCountryDefinitionDefault(): void
    {
        $cases = [
            null,
            $this->country('Germany'),
            $this->country('Germany', rawFormat: []),
            $this->country('Germany', translatedFormat: []),
            $this->country('Germany', translatedFormat: ['not' => ['address/city']]),
        ];

        foreach ($cases as $country) {
            $address = $this->customerAddress($country);
            $address->setCompany('Acme');
            $address->setDepartment('Sales');

            $component = $this->mount($address);
            $expected = [
                'Acme - Sales',
                'Max Mustermann',
                'Main St 1',
                '10115 Berlin',
            ];
            if ($country !== null) {
                $expected[] = 'Germany';
            }

            self::assertSame($expected, $this->joinLines($component->lines));
        }
    }

    public function testTranslatedAddressFormatWinsOverRawFormat(): void
    {
        $country = $this->country(
            'Germany',
            rawFormat: [['address/last_name', 'address/first_name']],
            translatedFormat: [['address/first_name', 'address/last_name'], ['address/city']],
        );

        $component = $this->mount($this->customerAddress($country));

        self::assertSame(['Max Mustermann', 'Berlin'], $this->joinLines($component->lines));
    }

    public function testRawAddressFormatUsedWhenTranslationIsMissing(): void
    {
        $country = $this->country(
            'Japan',
            rawFormat: [
                ['address/zipcode'],
                ['address/country_state', 'address/city', 'address/street'],
                ['address/last_name', 'address/first_name'],
            ],
        );

        $address = $this->customerAddress($country);
        $component = $this->mount($address);

        self::assertSame([
            '10115',
            'Bavaria Berlin Main St 1',
            'Mustermann Max',
        ], $this->joinLines($component->lines));
    }

    public function testSalutationAndCountryStateOmittedUnlessIncludedInFormat(): void
    {
        $defaultCountry = $this->country('Germany');
        $address = $this->customerAddress($defaultCountry);

        $defaultLines = $this->joinLines($this->mount($address)->lines);
        self::assertSame([
            'Max Mustermann',
            'Main St 1',
            '10115 Berlin',
            'Germany',
        ], $defaultLines);

        $fullCountry = $this->country('Germany', translatedFormat: [
            ['address/salutation', 'address/title', 'address/first_name', 'address/last_name'],
            ['address/country_state'],
            ['address/phone_number'],
            ['address/country'],
        ]);
        $address->setCountry($fullCountry);

        self::assertSame([
            'Herr Dr. Max Mustermann',
            'Bavaria',
            '+49 30 123456',
            'Germany',
        ], $this->joinLines($this->mount($address)->lines));
    }

    public function testNotSpecifiedSalutationIsOmitted(): void
    {
        $salutation = new SalutationEntity();
        $salutation->setId('sal');
        $salutation->setSalutationKey('not_specified');
        $salutation->setDisplayName('Not specified');
        $salutation->setTranslated(['displayName' => 'Not specified']);

        $country = $this->country('Germany', translatedFormat: [
            ['address/salutation', 'address/first_name', 'address/last_name'],
        ]);

        $address = $this->customerAddress($country);
        $address->setSalutation($salutation);

        $component = $this->mount($address);

        self::assertSame(['Max Mustermann'], $this->joinLines($component->lines));
        self::assertSame('address/first_name', $component->lines[0][0]['key']);
        self::assertSame('', $component->lines[0][0]['prefix']);
    }

    public function testCommaSpacingRulesMatchCore(): void
    {
        $country = $this->country('United States', translatedFormat: [
            ['address/city', 'symbol/comma', 'address/country_state', 'address/zipcode'],
            ['address/street', 'symbol/comma', 'address/city'],
            ['address/city', 'symbol/comma', 'address/company'],
            ['address/company', 'symbol/comma', 'address/city'],
        ]);

        $address = $this->customerAddress($country);
        $address->setStreet('Main St.');
        $address->setCompany('');

        $component = $this->mount($address);

        // Line 0: city + ',' (suffix ' ') + ' ' state + ' ' zip
        self::assertSame([
            ['key' => 'address/city', 'block' => 'city', 'value' => 'Berlin', 'prefix' => '', 'suffix' => ''],
            ['key' => 'symbol/comma', 'block' => '', 'value' => ',', 'prefix' => '', 'suffix' => ' '],
            ['key' => 'address/country_state', 'block' => 'countryState', 'value' => 'Bavaria', 'prefix' => ' ', 'suffix' => ''],
            ['key' => 'address/zipcode', 'block' => 'zipcode', 'value' => '10115', 'prefix' => ' ', 'suffix' => ''],
        ], $component->lines[0]);

        // Line 1: street ends with '.' (spaceless), so comma gets no trailing space
        self::assertSame('', $component->lines[1][1]['suffix']);
        self::assertSame('Main St., Berlin', $this->joinLine($component->lines[1]));

        // Line 2: trailing comma drops its suffix (trimmed line)
        self::assertSame('', $component->lines[2][1]['suffix']);
        self::assertSame('Berlin,', $this->joinLine($component->lines[2]));

        // Line 3: leading comma after empty field has no prefix or suffix
        self::assertSame('', $component->lines[3][0]['prefix']);
        self::assertSame('', $component->lines[3][0]['suffix']);
        self::assertSame(', Berlin', $this->joinLine($component->lines[3]));
    }

    public function testDashAndTildeConcatRemovalAtEdgesAndNextToEmptyFields(): void
    {
        $country = $this->country('Germany', translatedFormat: [
            ['address/company', 'symbol/dash', 'address/department'],
            ['address/company', 'symbol/tilde', 'address/department'],
            ['address/first_name', 'symbol/dash'],
            ['address/first_name', 'symbol/tilde'],
            ['symbol/dash'],
            ['symbol/dash', 'address/first_name', 'address/last_name'],
            ['symbol/tilde', 'address/first_name', 'address/company'],
            ['address/company', 'symbol/dash', 'address/title'],
        ]);

        // Both company and department empty; title present
        $address = $this->customerAddress($country);
        $address->setCompany('');
        $address->setDepartment('');
        $address->setTitle('Dr.');

        $component = $this->mount($address);

        self::assertSame([
            // lines 0 & 1 (empty - empty, empty ~ empty) omitted
            // line 2: trailing dash skipped
            'Max',
            // line 3: trailing tilde skipped
            'Max',
            // line 4: lone dash skipped
            // line 5: leading dash dropped when 3rd element arrives
            'Max Mustermann',
            // line 6: leading tilde dropped when trailing field is empty
            'Max',
            // line 7: leading dash kept with 1 remaining element (core slice(-1) quirk)
            '- Dr.',
        ], $this->joinLines($component->lines));

        // Company present, department empty -> trailing concat removed
        $address->setCompany('Acme');
        $address->setDepartment('');
        $component = $this->mount($address);
        self::assertSame('Acme', $this->joinLine($component->lines[0]));
        self::assertSame('Acme', $this->joinLine($component->lines[1]));

        // Both company and department present -> concat preserved
        $address->setDepartment('Sales');
        $component = $this->mount($address);
        self::assertSame('Acme - Sales', $this->joinLine($component->lines[0]));
        self::assertSame('Acme ~ Sales', $this->joinLine($component->lines[1]));
    }

    public function testUnknownKeysAreSkippedAndCleanAdjacentConcatSymbols(): void
    {
        $country = $this->country('Germany', translatedFormat: [
            ['custom/plugin_field'],
            ['address/company', 'symbol/dash', 'custom/plugin_field'],
            ['custom/plugin_field', 'address/first_name', 'address/last_name'],
        ]);

        $address = $this->customerAddress($country);
        $address->setCompany('Acme');

        $component = $this->mount($address);

        self::assertSame([
            'Acme',
            'Max Mustermann',
        ], $this->joinLines($component->lines));
    }

    public function testEmptyLinesAndWhitespaceOnlyValuesAreOmitted(): void
    {
        $country = $this->country('Germany', translatedFormat: [
            ['address/company', 'symbol/dash', 'address/department'],
            ['address/title'],
            ['address/first_name', 'address/last_name'],
        ]);

        $address = $this->customerAddress($country);
        $address->setCompany('   ');
        $address->setDepartment("\t");
        $address->setTitle(' ');
        $address->setFirstName('  Max ');
        $address->setLastName(' Mustermann  ');

        $component = $this->mount($address);

        self::assertSame(['Max Mustermann'], $this->joinLines($component->lines));
    }

    public function testStreetIncludesAdditionalLinesAndCountsNonEmptyWhenOnlyAdditionalLinePresent(): void
    {
        $country = $this->country('Germany', translatedFormat: [
            ['address/street'],
        ]);

        $address = $this->customerAddress($country);
        $address->setStreet('  Main St 1 ');
        $address->setAdditionalAddressLine1(' Floor 2 ');
        $address->setAdditionalAddressLine2(' Door 4 ');

        $component = $this->mount($address);
        self::assertSame([
            [
                'key' => 'address/street',
                'block' => 'street',
                'value' => 'Main St 1',
                'prefix' => '',
                'suffix' => '',
                'additionalLine1' => 'Floor 2',
                'additionalLine2' => 'Door 4',
            ],
        ], $component->lines[0]);

        // Street empty, additional line 1 non-empty -> still counts as non-empty
        $address->setStreet('');
        $address->setAdditionalAddressLine1('Building B');
        $address->setAdditionalAddressLine2('');

        $component = $this->mount($address);
        self::assertCount(1, $component->lines);
        self::assertSame('', $component->lines[0][0]['value']);
        self::assertSame('Building B', $component->lines[0][0]['additionalLine1']);

        // All three empty -> line omitted
        $address->setAdditionalAddressLine1('');
        $component = $this->mount($address);
        self::assertSame([], $component->lines);
    }

    public function testOrderAddressEntityIsFormatted(): void
    {
        $address = new OrderAddressEntity();
        $address->setId('order-1');
        $address->setFirstName('Erika');
        $address->setLastName('Musterfrau');
        $address->setStreet('Ringstr. 5');
        $address->setZipcode('80331');
        $address->setCity('München');
        $address->setCountry($this->country('Deutschland'));

        $component = $this->mount($address);

        self::assertSame([
            'Erika Musterfrau',
            'Ringstr. 5',
            '80331 München',
            'Deutschland',
        ], $this->joinLines($component->lines));
    }

    public function testRenderTemplateOutputsFirstAndBodyLinesStreetBreaksAndCountryStateBreak(): void
    {
        $country = $this->country('United States', translatedFormat: [
            ['address/company', 'symbol/dash', 'address/department'],
            ['address/first_name', 'address/last_name'],
            ['address/street'],
            ['address/city', 'symbol/comma', 'address/country_state', 'address/zipcode'],
            ['address/country'],
        ]);

        $address = $this->customerAddress($country);
        $address->setCompany('');
        $address->setDepartment('');
        $address->setAdditionalAddressLine1('Suite 300');
        $address->setAdditionalAddressLine2('Back entrance');

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Format :address="address" />',
            ['address' => $address],
        );

        self::assertStringContainsString('class="vi-address-format d-flex flex-column"', $html);
        // Empty company-department row is skipped, so name line is first (bold)
        self::assertStringContainsString(
            'class="vi-address-format__line d-block fw-semibold text-body">Max Mustermann</span>',
            $html,
        );
        self::assertStringContainsString(
            'class="vi-address-format__line d-block fs-6 text-muted">Main St 1<br>Suite 300<br>Back entrance</span>',
            $html,
        );
        self::assertStringContainsString(
            'class="vi-address-format__line d-block fs-6 text-muted">Berlin,  Bavaria<br> 10115</span>',
            $html,
        );
        self::assertStringContainsString(
            'class="vi-address-format__line d-block fs-6 text-muted">United States</span>',
            $html,
        );
    }

    public function testRenderTemplateAllowsFieldBlockOverridesAndCvaOverrides(): void
    {
        $country = $this->country('Germany', translatedFormat: [
            ['address/first_name', 'address/last_name'],
            ['address/street'],
            ['address/zipcode', 'address/city'],
        ]);

        $address = $this->customerAddress($country);
        $address->setAdditionalAddressLine1('Floor 2');

        $html = $this->renderWithComponents(
            <<<'TWIG'
            <twig:ViewsTheme:Address:Format
                :address="address"
                :cva="{ line: { variants: { first: { true: 'custom-first', false: 'custom-body' } } } }"
            >
                <twig:block name="street"><strong>{{ segment.value }}</strong>{% if segment.additionalLine1 %}<br><em>{{ segment.additionalLine1 }}</em>{% endif %}</twig:block>
                <twig:block name="city"><mark>{{ segment.value }}</mark></twig:block>
            </twig:ViewsTheme:Address:Format>
            TWIG,
            ['address' => $address],
        );

        self::assertStringContainsString('class="vi-address-format__line d-block custom-first">Max Mustermann</span>', $html);
        self::assertStringContainsString('class="vi-address-format__line d-block custom-body"><strong>Main St 1</strong><br><em>Floor 2</em></span>', $html);
        self::assertStringContainsString('class="vi-address-format__line d-block custom-body">10115 <mark>Berlin</mark></span>', $html);
    }

    public function testRenderTemplateAllowsAdditionalLineBlockOverrideWithoutReplacingStreet(): void
    {
        $country = $this->country('Germany', translatedFormat: [
            ['address/street'],
        ]);

        $address = $this->customerAddress($country);
        $address->setAdditionalAddressLine1('Floor 2');

        $html = $this->renderWithComponents(
            <<<'TWIG'
            <twig:ViewsTheme:Address:Format :address="address">
                <twig:block name="additionalLine1"><em>{{ segment.additionalLine1 }}</em></twig:block>
            </twig:ViewsTheme:Address:Format>
            TWIG,
            ['address' => $address],
        );

        self::assertStringContainsString('Main St 1<br><em>Floor 2</em>', $html);
    }

    private function mount(CustomerAddressEntity|OrderAddressEntity|null $address): Format
    {
        $component = new Format();
        $component->address = $address;
        $component->postMount([]);

        return $component;
    }

    /**
     * @param list<list<array{value: string, prefix: string, suffix: string}>> $lines
     *
     * @return list<string>
     */
    private function joinLines(array $lines): array
    {
        return array_map($this->joinLine(...), $lines);
    }

    /**
     * @param list<array{value: string, prefix: string, suffix: string}> $line
     */
    private function joinLine(array $line): string
    {
        $out = '';
        foreach ($line as $segment) {
            $out .= $segment['prefix'] . $segment['value'] . $segment['suffix'];
        }

        return $out;
    }

    private function customerAddress(?CountryEntity $country): CustomerAddressEntity
    {
        $address = new CustomerAddressEntity();
        $address->setId('addr-1');
        $address->setTitle('Dr.');
        $address->setFirstName('Max');
        $address->setLastName('Mustermann');
        $address->setStreet('Main St 1');
        $address->setZipcode('10115');
        $address->setCity('Berlin');
        $address->setPhoneNumber('+49 30 123456');

        $salutation = new SalutationEntity();
        $salutation->setId('sal-1');
        $salutation->setSalutationKey('mr');
        $salutation->setDisplayName('Mr.');
        $salutation->setTranslated(['displayName' => 'Herr']);
        $address->setSalutation($salutation);

        $state = new CountryStateEntity();
        $state->setId('state-1');
        $state->setName('Bayern');
        $state->setTranslated(['name' => 'Bavaria']);
        $address->setCountryState($state);

        if ($country !== null) {
            $address->setCountry($country);
        }

        return $address;
    }

    /**
     * @param array<mixed>|null $rawFormat
     * @param array<mixed>|null $translatedFormat
     */
    private function country(
        string $name,
        ?array $rawFormat = null,
        ?array $translatedFormat = null,
    ): CountryEntity {
        $country = new CountryEntity();
        $country->setId('country-1');
        $country->setName($name);
        $country->setShippingAvailable(true);

        $translated = ['name' => $name];
        if ($translatedFormat !== null) {
            $translated['addressFormat'] = $translatedFormat;
        }
        $country->setTranslated($translated);

        if ($rawFormat !== null) {
            /** @var list<list<string>> $rawFormat */
            $country->setAddressFormat($rawFormat);
        }

        return $country;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderWithComponents(string $template, array $context = []): string
    {
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $twig = new Environment(new ChainLoader([
            new ArrayLoader(['entry.html.twig' => $template]),
            $fsLoader,
        ]));
        $twig->setLexer(new ComponentLexer($twig));

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Address:Format' => static fn (): Format => new Format(),
        ]);

        $map = [
            'ViewsTheme:Address:Format' => [
                'key' => 'ViewsTheme:Address:Format',
                'service_id' => Format::class,
                'class' => Format::class,
                'template' => '@ViewsTheme/components/Address/Format.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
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
}
