<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Account;

use PHPUnit\Framework\Attributes\DataProvider;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\Framework\Validation\DataBag\DataBag;
use Shopware\Core\Framework\Validation\DataBag\RequestDataBag;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Webflare\ViewsTheme\Resources\views\components\Account\Register;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\AccountType;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Company;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Name;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Salutation;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Title;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class RegisterTest extends ComponentRenderTestCase
{
    private SystemConfigService $config;

    #[DataProvider('createAccountCheckedProvider')]
    public function testCreateAccountChecked(
        mixed $data,
        bool $guestSelectable,
        int $createDefault,
        bool $expected,
    ): void {
        $component = $this->createComponent($createDefault);
        $component->data = $data;
        $component->guestSelectable = $guestSelectable;
        $component->postMount([]);

        self::assertSame($expected, $component->createAccountChecked);
    }

    /**
     * @return iterable<string, array{0: mixed, 1: bool, 2: int, 3: bool}>
     */
    public static function createAccountCheckedProvider(): iterable
    {
        yield 'empty bag guest config on' => [new DataBag(), true, 1, true];
        yield 'empty bag guest config off' => [new DataBag(), true, 0, false];
        yield 'null data guest config on' => [null, true, 1, true];
        yield 'repost guest omits key despite config on' => [new DataBag(['email' => 'a@b.c']), true, 1, false];
        yield 'repost create account true' => [new DataBag(['email' => 'a@b.c', 'createCustomerAccount' => 'true']), true, 0, true];
        yield 'repost create account 1' => [new DataBag(['email' => 'a@b.c', 'createCustomerAccount' => '1']), true, 0, true];
        yield 'account register ignores config off' => [new DataBag(), false, 0, true];
        yield 'account register ignores omitted key on filled bag' => [new DataBag(['email' => 'a@b.c']), false, 0, true];
    }

    public function testPersonalDataMergesTopLevelRepostValuesIntoBillingAddress(): void
    {
        $component = $this->createComponent(1);
        $component->data = new RequestDataBag([
            'salutationId' => 'sal-mr',
            'accountType' => CustomerEntity::ACCOUNT_TYPE_BUSINESS,
            'title' => 'Dr.',
            'vatIds' => ['DE123456789'],
            'birthdayDay' => '15',
            'birthdayMonth' => '6',
            'birthdayYear' => '1990',
            'billingAddress' => [
                'firstName' => 'Max',
                'lastName' => 'Mustermann',
                'company' => 'Acme GmbH',
                'department' => 'Sales',
            ],
        ]);
        $component->postMount([]);

        self::assertIsArray($component->personalData);
        self::assertSame('sal-mr', $component->personalData['salutationId']);
        self::assertSame(CustomerEntity::ACCOUNT_TYPE_BUSINESS, $component->personalData['accountType']);
        self::assertSame('Dr.', $component->personalData['title']);
        self::assertSame(['DE123456789'], $component->personalData['vatIds']);
        self::assertSame('15', $component->personalData['birthdayDay']);
        self::assertSame('6', $component->personalData['birthdayMonth']);
        self::assertSame('1990', $component->personalData['birthdayYear']);
        self::assertSame('Max', $component->personalData['firstName']);
        self::assertSame('Mustermann', $component->personalData['lastName']);
        self::assertSame('Acme GmbH', $component->personalData['company']);
        self::assertSame('Sales', $component->personalData['department']);
    }

    public function testRegisterRendersTopLevelPersonalNamesForBillingAndPrefixedNamesForShipping(): void
    {
        $data = new RequestDataBag([
            'salutationId' => 'sal-mr',
            'accountType' => CustomerEntity::ACCOUNT_TYPE_BUSINESS,
            'title' => 'Dr.',
            'vatIds' => ['DE123456789'],
            'billingAddress' => [
                'firstName' => 'Max',
                'lastName' => 'Mustermann',
                'company' => 'Acme GmbH',
            ],
            'shippingAddress' => [
                'salutationId' => 'sal-mrs',
                'accountType' => CustomerEntity::ACCOUNT_TYPE_PRIVATE,
                'title' => 'Prof.',
                'firstName' => 'Erika',
                'lastName' => 'Musterfrau',
            ],
        ]);

        $html = $this->renderRegister($data);

        self::assertStringContainsString('id="billingAddressaccountType" name="accountType" violation="/accountType"', $html);
        self::assertStringContainsString('id="billingAddresspersonalSalutation" name="salutationId" violation="/salutationId" value="sal-mr"', $html);
        self::assertStringContainsString('id="billingAddresspersonalTitle" name="title" violation="/title" value="Dr."', $html);
        self::assertStringContainsString('name="billingAddress[firstName]"', $html);
        self::assertStringContainsString('name="billingAddress[lastName]"', $html);
        self::assertStringContainsString('name="vatIds[]" violation="/vatIds" value="DE123456789"', $html);

        self::assertStringContainsString('id="shippingAddressaccountType" name="shippingAddress[accountType]" violation="/shippingAddress/accountType"', $html);
        self::assertStringContainsString('id="shippingAddresspersonalSalutation" name="shippingAddress[salutationId]" violation="/shippingAddress/salutationId" value="sal-mrs"', $html);
        self::assertStringContainsString('id="shippingAddresspersonalTitle" name="shippingAddress[title]" violation="/shippingAddress/title" value="Prof."', $html);
        self::assertStringContainsString('name="billingAddress[company]" violation="/billingAddress/company" value="Acme GmbH" required', $html);
        self::assertStringContainsString('name="shippingAddress[company]" violation="/shippingAddress/company" value="" required', $html);
        self::assertStringNotContainsString('name="shippingAddress[vatIds][]"', $html);
    }

    public function testRegisterShowsOptionalCompanyAndDepartmentOnlyOnShippingWhenAccountTypeSelectionIsOff(): void
    {
        $html = $this->renderRegister(new RequestDataBag(), showAccountTypeSelection: false);

        self::assertStringNotContainsString('name="accountType"', $html);
        self::assertStringNotContainsString('name="billingAddress[company]"', $html);
        self::assertStringNotContainsString('name="billingAddress[department]"', $html);
        self::assertStringNotContainsString('name="vatIds[]"', $html);

        self::assertStringNotContainsString('name="shippingAddress[accountType]"', $html);
        self::assertStringContainsString('name="shippingAddress[company]" violation="/shippingAddress/company" value="">', $html);
        self::assertStringNotContainsString('name="shippingAddress[company]" violation="/shippingAddress/company" value="" required', $html);
        self::assertStringContainsString('name="shippingAddress[department]"', $html);
        self::assertStringNotContainsString('name="shippingAddress[vatIds][]"', $html);
    }

    private function renderRegister(RequestDataBag $data, bool $showAccountTypeSelection = true): string
    {
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => match ($key) {
                'core.loginRegistration.showAccountTypeSelection' => $showAccountTypeSelection,
                'core.loginRegistration.showSalutation',
                'core.loginRegistration.showTitleField' => true,
                'core.loginRegistration.passwordMinLength' => 0,
                default => false,
            },
        );
        $this->config = $config;
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnArgument(0);
        $accessor = new SalesChannelContextAccessor(new RequestStack());
        $requests = new RequestStack();

        return $this->renderComponent(
            '<twig:ViewsTheme:Account:Register :data="data" />',
            ['data' => $data],
            [
                'ViewsTheme:Account:Form:Personal' => ['Account', 'Form', 'Personal'],
                'ViewsTheme:Form:Toggle' => ['Form', 'Toggle'],
                'ViewsTheme:Form:Handler' => 'stub/FormHandler.html.twig',
                'ViewsTheme:Grid' => 'stub/Grid.html.twig',
                'ViewsTheme:Button' => 'stub/Button.html.twig',
                'ViewsTheme:Form:Select' => 'stub/FormSelect.html.twig',
                'ViewsTheme:Form:Input' => 'stub/FormInput.html.twig',
                'ViewsTheme:Form:Switch' => 'stub/Noop.html.twig',
                'ViewsTheme:Account:Input:Credentials' => 'stub/Noop.html.twig',
                'ViewsTheme:Account:Input:Birthday' => 'stub/Noop.html.twig',
                'ViewsTheme:Address:Form' => 'stub/Noop.html.twig',
                'ViewsTheme:Captcha' => 'stub/Noop.html.twig',
                'ViewsTheme:Privacy:Note' => 'stub/Noop.html.twig',
            ],
            templates: [
                'stub/FormHandler.html.twig' => '<form>{% block content %}{% endblock %}</form>',
                'stub/Grid.html.twig' => '<div>{% block content %}{% endblock %}</div>',
                'stub/Button.html.twig' => '<button></button>',
                'stub/Noop.html.twig' => '',
                'stub/FormSelect.html.twig' => '{% props id = "", name = "", value = "", violationPath = "" %}<select id="{{ id }}" name="{{ name }}" violation="{{ violationPath }}" value="{{ value }}"></select>',
                'stub/FormInput.html.twig' => '{% props id = "", name = "", value = "", violationPath = "", validationRules = null %}<input id="{{ id }}" name="{{ name }}" violation="{{ violationPath }}" value="{{ value }}"{% if validationRules and "required" in validationRules %} required{% endif %}>',
            ],
            classComponents: [
                'ViewsTheme:Account:Register' => [
                    'class' => Register::class,
                    'factory' => static fn (): Register => new Register($config, $accessor, $translator, $requests),
                    'template' => ['Account', 'Register'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Address:Input:AccountType' => [
                    'class' => AccountType::class,
                    'factory' => static fn (): AccountType => new AccountType($config, $accessor, $translator, $requests),
                    'template' => ['Address', 'Input', 'AccountType'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Address:Input:Company' => [
                    'class' => Company::class,
                    'factory' => static fn (): Company => new Company($requests),
                    'template' => ['Address', 'Input', 'Company'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Address:Input:Salutation' => [
                    'class' => Salutation::class,
                    'factory' => static fn (): Salutation => new Salutation($config, $accessor, $requests),
                    'template' => ['Address', 'Input', 'Salutation'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Address:Input:Title' => [
                    'class' => Title::class,
                    'factory' => static fn (): Title => new Title($config, $accessor, $requests),
                    'template' => ['Address', 'Input', 'Title'],
                    'post_mount' => ['postMount'],
                ],
                'ViewsTheme:Address:Input:Name' => [
                    'class' => Name::class,
                    'factory' => static fn (): Name => new Name($requests),
                    'template' => ['Address', 'Input', 'Name'],
                    'post_mount' => ['postMount'],
                ],
            ],
        );
    }

    protected function configValue(string $key): mixed
    {
        return $this->config->get($key);
    }

    private function createComponent(int $createDefault): Register
    {
        $config = $this->createMock(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => match ($key) {
                'core.loginRegistration.createCustomerAccountDefault' => $createDefault,
                'core.loginRegistration.passwordMinLength' => 0,
                default => false,
            }
        );

        return new Register(
            $config,
            new SalesChannelContextAccessor(new RequestStack()),
            $this->createStub(TranslatorInterface::class),
            new RequestStack(),
        );
    }
}
