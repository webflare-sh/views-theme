<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\PropertyAccess\PropertyAccessor;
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
use Twig\TwigFunction;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\AccountType;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Company;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Twig\ViUtilities;

final class CompanyTest extends TestCase
{
    public function testDefaultsMatchBackwardsCompatibleValues(): void
    {
        $component = new Company(new RequestStack());
        $component->postMount([]);

        self::assertTrue($component->companyRequired);
        self::assertTrue($component->showDepartment);
        self::assertTrue($component->showVat);
        self::assertFalse($component->vatRequired);
    }

    public function testCompanyTemplateDefaultPropsRenderRequiredCompanyOptionalDepartmentAndVat(): void
    {
        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Input:Company />',
            showAccountTypeSelection: false,
        );

        self::assertStringContainsString('name="company" required', $html);
        self::assertStringContainsString('name="department"', $html);
        self::assertStringNotContainsString('name="department" required', $html);
        self::assertStringContainsString('name="vatIds[]"', $html);
        self::assertStringNotContainsString('name="vatIds[]" required', $html);
    }

    public function testCompanyTemplateRespectsRequiredAndDepartmentProps(): void
    {
        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Input:Company :companyRequired="false" :showDepartment="false" :vatRequired="true" />',
            showAccountTypeSelection: false,
        );

        self::assertStringContainsString('name="company"', $html);
        self::assertStringNotContainsString('name="company" required', $html);
        self::assertStringNotContainsString('name="department"', $html);
        self::assertStringContainsString('name="vatIds[]" required', $html);
    }

    public function testProfileHidesCompanyForPrivateCustomerWhenSelectionIsOff(): void
    {
        $customer = $this->createCustomer(CustomerEntity::ACCOUNT_TYPE_PRIVATE, vatIdRequired: true);

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Account:Profile:Personal :customer="customer" />',
            showAccountTypeSelection: false,
            context: ['customer' => $customer],
        );

        self::assertStringNotContainsString('name="company"', $html);
        self::assertStringNotContainsString('name="department"', $html);
        self::assertStringNotContainsString('name="vatIds[]"', $html);
    }

    public function testProfileBusinessCustomerHidesDepartmentAndPropagatesVatRequiredWhenSelectionIsOff(): void
    {
        $customer = $this->createCustomer(CustomerEntity::ACCOUNT_TYPE_BUSINESS, vatIdRequired: true);

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Account:Profile:Personal :customer="customer" />',
            showAccountTypeSelection: false,
            context: ['customer' => $customer],
        );

        self::assertStringContainsString('name="company" required', $html);
        self::assertStringNotContainsString('name="department"', $html);
        self::assertStringContainsString('name="vatIds[]" required', $html);
    }

    public function testProfileHidesDepartmentAndPropagatesVatRequiredWhenSelectionIsOn(): void
    {
        $customer = $this->createCustomer(CustomerEntity::ACCOUNT_TYPE_PRIVATE, vatIdRequired: true);

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Account:Profile:Personal :customer="customer" />',
            showAccountTypeSelection: true,
            context: ['customer' => $customer],
        );

        self::assertStringContainsString('name="accountType"', $html);
        self::assertStringContainsString('name="company" required', $html);
        self::assertStringNotContainsString('name="department"', $html);
        self::assertStringContainsString('name="vatIds[]" required', $html);
    }

    public function testAddressEditorShowsOptionalCompanyAndDepartmentWithoutVatWhenSelectionIsOff(): void
    {
        $address = new CustomerAddressEntity();
        $address->setId('addr-1');
        $address->setCompany('Acme GmbH');
        $address->setDepartment('Sales');

        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Editor action="/save" :data="address" />',
            showAccountTypeSelection: false,
            context: ['address' => $address],
        );

        self::assertStringNotContainsString('name="address[accountType]"', $html);
        self::assertStringContainsString('name="address[company]"', $html);
        self::assertStringNotContainsString('name="address[company]" required', $html);
        self::assertStringContainsString('name="address[department]"', $html);
        self::assertStringNotContainsString('vatIds', $html);
    }

    public function testAddressEditorRespectsShowVatWhenSelectionIsOff(): void
    {
        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Editor action="/save" :showVat="true" />',
            showAccountTypeSelection: false,
        );

        self::assertStringContainsString('name="address[company]"', $html);
        self::assertStringNotContainsString('name="address[company]" required', $html);
        self::assertStringContainsString('name="address[department]"', $html);
        self::assertStringContainsString('name="address[vatIds][]"', $html);
    }

    public function testAddressEditorKeepsAccountTypeToggleAndRequiredCompanyWhenSelectionIsOn(): void
    {
        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Editor action="/save" />',
            showAccountTypeSelection: true,
        );

        self::assertStringContainsString('name="address[accountType]"', $html);
        self::assertStringContainsString('name="address[company]" required', $html);
        self::assertStringContainsString('name="address[department]"', $html);
        self::assertStringNotContainsString('vatIds', $html);
    }

    public function testStandaloneAccountTypeOptionalCompanyForwardsCompanyRequiredAndShowVat(): void
    {
        $html = $this->renderWithComponents(
            '<twig:ViewsTheme:Address:Input:AccountType prefix="address" :showOptionalCompany="true" :showVat="true" />',
            showAccountTypeSelection: false,
        );

        self::assertStringNotContainsString('name="address[accountType]"', $html);
        self::assertStringContainsString('name="address[company]"', $html);
        self::assertStringNotContainsString('name="address[company]" required', $html);
        self::assertStringContainsString('name="address[department]"', $html);
        self::assertStringContainsString('name="address[vatIds][]"', $html);
    }

    private function createCustomer(string $accountType, bool $vatIdRequired): CustomerEntity
    {
        $country = new CountryEntity();
        $country->setVatIdRequired($vatIdRequired);

        $address = new CustomerAddressEntity();
        $address->setCountry($country);

        $customer = new CustomerEntity();
        $customer->setFirstName('Jane');
        $customer->setLastName('Doe');
        $customer->setAccountType($accountType);
        $customer->setActiveBillingAddress($address);

        return $customer;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderWithComponents(string $template, bool $showAccountTypeSelection, array $context = []): string
    {
        $viewsDir = \dirname(__DIR__, 7) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $stubs = [
            'entry.html.twig' => $template,
            'stub/FormHandler.html.twig' => '<form>{% block content %}{% endblock %}</form>',
            'stub/Grid.html.twig' => '<div>{% block content %}{% endblock %}</div>',
            'stub/Button.html.twig' => '<button></button>',
            'stub/Noop.html.twig' => '',
            'stub/FormSelect.html.twig' => '{% props name = "", validationRules = null %}<select name="{{ name }}"{% if validationRules and "required" in validationRules %} required{% endif %}></select>',
            'stub/FormInput.html.twig' => '{% props name = "", validationRules = null %}<input name="{{ name }}"{% if validationRules and "required" in validationRules %} required{% endif %}>',
        ];

        $twig = new Environment(new ChainLoader([new ArrayLoader($stubs), $fsLoader]));
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));
        $twig->addFunction(new TwigFunction('path', static fn (string $name): string => '/' . $name));
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => $key === 'core.loginRegistration.showAccountTypeSelection'
                ? $showAccountTypeSelection
                : false,
        );
        $twig->addFunction(new TwigFunction('config', static fn (string $key): mixed => $config->get($key)));
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        $stack = new ComponentStack();
        $components = new ServiceLocator([
            'ViewsTheme:Address:Input:AccountType' => static fn (): AccountType => new AccountType(
                $config,
                new SalesChannelContextAccessor(new RequestStack()),
                $translator,
                new RequestStack(),
            ),
            'ViewsTheme:Address:Input:Company' => static fn (): Company => new Company(new RequestStack()),
        ]);

        $map = [
            'ViewsTheme:Account:Profile:Personal' => ['key' => 'ViewsTheme:Account:Profile:Personal', 'template' => '@ViewsTheme/components/Account/Profile/Personal.html.twig', 'anonymous' => true],
            'ViewsTheme:Account:Form:Personal' => ['key' => 'ViewsTheme:Account:Form:Personal', 'template' => '@ViewsTheme/components/Account/Form/Personal.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Editor' => ['key' => 'ViewsTheme:Address:Editor', 'template' => '@ViewsTheme/components/Address/Editor.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Form' => ['key' => 'ViewsTheme:Address:Form', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Input:AccountType' => [
                'key' => 'ViewsTheme:Address:Input:AccountType',
                'service_id' => AccountType::class,
                'class' => AccountType::class,
                'template' => '@ViewsTheme/components/Address/Input/AccountType.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Address:Input:Company' => [
                'key' => 'ViewsTheme:Address:Input:Company',
                'service_id' => Company::class,
                'class' => Company::class,
                'template' => '@ViewsTheme/components/Address/Input/Company.html.twig',
                'expose_public_props' => true,
                'attributes_var' => 'attributes',
                'post_mount' => ['postMount'],
            ],
            'ViewsTheme:Form:Toggle' => ['key' => 'ViewsTheme:Form:Toggle', 'template' => '@ViewsTheme/components/Form/Toggle.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Handler' => ['key' => 'ViewsTheme:Form:Handler', 'template' => 'stub/FormHandler.html.twig', 'anonymous' => true],
            'ViewsTheme:Grid' => ['key' => 'ViewsTheme:Grid', 'template' => 'stub/Grid.html.twig', 'anonymous' => true],
            'ViewsTheme:Button' => ['key' => 'ViewsTheme:Button', 'template' => 'stub/Button.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Select' => ['key' => 'ViewsTheme:Form:Select', 'template' => 'stub/FormSelect.html.twig', 'anonymous' => true],
            'ViewsTheme:Form:Input' => ['key' => 'ViewsTheme:Form:Input', 'template' => 'stub/FormInput.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Input:Salutation' => ['key' => 'ViewsTheme:Address:Input:Salutation', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Input:Title' => ['key' => 'ViewsTheme:Address:Input:Title', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Address:Input:Name' => ['key' => 'ViewsTheme:Address:Input:Name', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
            'ViewsTheme:Account:Input:Birthday' => ['key' => 'ViewsTheme:Account:Input:Birthday', 'template' => 'stub/Noop.html.twig', 'anonymous' => true],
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
