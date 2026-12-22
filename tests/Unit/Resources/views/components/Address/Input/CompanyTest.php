<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use Shopware\Core\Checkout\Customer\Aggregate\CustomerAddress\CustomerAddressEntity;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\System\Country\CountryEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\AccountType;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Company;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class CompanyTest extends ComponentRenderTestCase
{
    private SystemConfigService $config;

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
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => $key === 'core.loginRegistration.showAccountTypeSelection'
                ? $showAccountTypeSelection
                : false,
        );
        $this->config = $config;
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);

        return $this->renderComponent(
            $template,
            $context,
            [
                'ViewsTheme:Account:Profile:Personal' => ['Account', 'Profile', 'Personal'],
                'ViewsTheme:Account:Form:Personal' => ['Account', 'Form', 'Personal'],
                'ViewsTheme:Address:Editor' => ['Address', 'Editor'],
                'ViewsTheme:Address:Form' => 'stub/Noop.html.twig',
                'ViewsTheme:Form:Toggle' => ['Form', 'Toggle'],
                'ViewsTheme:Form:Handler' => 'stub/FormHandler.html.twig',
                'ViewsTheme:Grid' => 'stub/Grid.html.twig',
                'ViewsTheme:Button' => 'stub/Button.html.twig',
                'ViewsTheme:Form:Select' => 'stub/FormSelect.html.twig',
                'ViewsTheme:Form:Input' => 'stub/FormInput.html.twig',
                'ViewsTheme:Address:Input:Salutation' => 'stub/Noop.html.twig',
                'ViewsTheme:Address:Input:Title' => 'stub/Noop.html.twig',
                'ViewsTheme:Address:Input:Name' => 'stub/Noop.html.twig',
                'ViewsTheme:Account:Input:Birthday' => 'stub/Noop.html.twig',
            ],
            templates: [
                'stub/FormHandler.html.twig' => '<form>{% block content %}{% endblock %}</form>',
                'stub/Grid.html.twig' => '<div>{% block content %}{% endblock %}</div>',
                'stub/Button.html.twig' => '<button></button>',
                'stub/Noop.html.twig' => '',
                'stub/FormSelect.html.twig' => '{% props name = "", validationRules = null %}<select name="{{ name }}"{% if validationRules and "required" in validationRules %} required{% endif %}></select>',
                'stub/FormInput.html.twig' => '{% props name = "", validationRules = null %}<input name="{{ name }}"{% if validationRules and "required" in validationRules %} required{% endif %}>',
            ],
            classComponents: [
                'ViewsTheme:Address:Input:AccountType' => [
                    'class' => AccountType::class,
                    'factory' => static fn (): AccountType => new AccountType(
                        $config,
                        new SalesChannelContextAccessor(new RequestStack()),
                        $translator,
                        new RequestStack(),
                    ),
                    'template' => ['Address', 'Input', 'AccountType'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Address:Input:Company' => [
                    'class' => Company::class,
                    'factory' => static fn (): Company => new Company(new RequestStack()),
                    'template' => ['Address', 'Input', 'Company'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }

    protected function configValue(string $key): mixed
    {
        return $this->config->get($key);
    }
}
