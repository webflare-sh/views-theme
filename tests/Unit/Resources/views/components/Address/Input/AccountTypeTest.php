<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use Webflare\ViewsTheme\Resources\views\components\Address\Input\AccountType;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Symfony\Component\HttpFoundation\RequestStack;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Contracts\Translation\TranslatorInterface;

final class AccountTypeTest extends TestCase
{
    public function testPrivateProfileHidesCompanyFieldsWhenAccountTypeSelectionIsOff(): void
    {
        $customer = new CustomerEntity();
        $customer->setAccountType(CustomerEntity::ACCOUNT_TYPE_PRIVATE);

        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->data = $customer;
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertFalse($component->showCompany);
        self::assertFalse($component->companyAlways);
        self::assertSame(CustomerEntity::ACCOUNT_TYPE_PRIVATE, $component->accountTypeValue);
    }

    public function testBusinessProfileShowsCompanyFieldsWhenAccountTypeSelectionIsOff(): void
    {
        $customer = new CustomerEntity();
        $customer->setAccountType(CustomerEntity::ACCOUNT_TYPE_BUSINESS);

        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->data = $customer;
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertTrue($component->showCompany);
        self::assertFalse($component->companyAlways);
        self::assertSame(CustomerEntity::ACCOUNT_TYPE_BUSINESS, $component->accountTypeValue);
    }

    public function testExplicitPrivateAccountTypeInDataWinsOverNonEmptyCompany(): void
    {
        $customer = new CustomerEntity();
        $customer->setAccountType(CustomerEntity::ACCOUNT_TYPE_PRIVATE);
        $customer->setCompany('Acme GmbH');

        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->data = $customer;
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertSame(CustomerEntity::ACCOUNT_TYPE_PRIVATE, $component->accountTypeValue);
        self::assertFalse($component->showCompany);
    }

    public function testExplicitAccountTypePropWinsOverDataAccountTypeAndCompany(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->accountType = CustomerEntity::ACCOUNT_TYPE_PRIVATE;
        $component->data = [
            'accountType' => CustomerEntity::ACCOUNT_TYPE_BUSINESS,
            'company' => 'Acme GmbH',
        ];
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertSame(CustomerEntity::ACCOUNT_TYPE_PRIVATE, $component->accountTypeValue);
        self::assertFalse($component->showCompany);
    }

    public function testCompanyValueInfersBusinessWhenAccountTypeIsMissing(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->data = ['company' => 'Acme GmbH'];
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertSame(CustomerEntity::ACCOUNT_TYPE_BUSINESS, $component->accountTypeValue);
        self::assertTrue($component->showCompany);
    }

    public function testAccountTypeSelectionOnShowsSelectAndCompanyForPrivateCustomer(): void
    {
        $customer = new CustomerEntity();
        $customer->setAccountType(CustomerEntity::ACCOUNT_TYPE_PRIVATE);

        $component = $this->createComponent(showAccountTypeSelection: true);
        $component->data = $customer;
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertTrue($component->showAccountType);
        self::assertTrue($component->showCompany);
        self::assertSame(CustomerEntity::ACCOUNT_TYPE_PRIVATE, $component->accountTypeValue);
    }

    public function testHiddenSelectWithAccountTypeSelectionOnShowsCompanyWhenRequested(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: true);
        $component->hideCustomerTypeSelect = true;
        $component->showCompanyFields = true;
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertTrue($component->showCompany);
    }

    public function testBusinessWithoutShowCompanyFieldsKeepsCompanyHiddenWhenSelectionIsOff(): void
    {
        $customer = new CustomerEntity();
        $customer->setAccountType(CustomerEntity::ACCOUNT_TYPE_BUSINESS);

        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->data = $customer;
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertFalse($component->showCompany);
    }

    public function testCompanyFieldsStayHiddenWhenNotRequestedAndAccountTypeIsOff(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertFalse($component->showCompany);
    }

    public function testOnlyCompanyRegistrationForcesBusinessAndCompany(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->onlyCompanyRegistration = true;
        $component->postMount([]);

        self::assertTrue($component->showAccountType);
        self::assertTrue($component->companyAlways);
        self::assertTrue($component->showCompany);
        self::assertSame(CustomerEntity::ACCOUNT_TYPE_BUSINESS, $component->accountTypeValue);
    }

    public function testUnprefixedNameDropsFieldAndViolationPrefixWhileKeepingIdPrefix(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: true);
        $component->prefix = 'billingAddress';
        $component->prefixedName = false;
        $component->postMount([]);

        self::assertSame('billingAddressaccountType', $component->field['id']);
        self::assertSame('accountType', $component->field['name']);
        self::assertSame('/accountType', $component->field['violationPath']);
    }

    public function testPrefixedNameDefaultsToTrueForShippingAddress(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: true);
        $component->prefix = 'shippingAddress';
        $component->postMount([]);

        self::assertSame('shippingAddressaccountType', $component->field['id']);
        self::assertSame('shippingAddress[accountType]', $component->field['name']);
        self::assertSame('/shippingAddress/accountType', $component->field['violationPath']);
    }

    public function testOptionalCompanyShowsOptionalBlockWhenAccountTypeSelectionIsOff(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->prefix = 'address';
        $component->showCompanyFields = true;
        $component->showOptionalCompany = true;
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertTrue($component->showCompany);
        self::assertFalse($component->companyRequired);
    }

    public function testOptionalCompanyStaysOptionalEvenWhenEditingAddressWithSavedCompany(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->prefix = 'address';
        $component->data = ['company' => 'Acme GmbH', 'department' => 'Sales'];
        $component->showCompanyFields = true;
        $component->showOptionalCompany = true;
        $component->postMount([]);

        self::assertFalse($component->showAccountType);
        self::assertTrue($component->showCompany);
        self::assertFalse($component->companyRequired);
    }

    public function testOptionalCompanyUsesToggleAndRequiredCompanyWhenAccountTypeSelectionIsOn(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: true);
        $component->prefix = 'address';
        $component->showCompanyFields = true;
        $component->showOptionalCompany = true;
        $component->postMount([]);

        self::assertTrue($component->showAccountType);
        self::assertTrue($component->showCompany);
        self::assertTrue($component->companyRequired);
    }

    public function testOnlyCompanyRegistrationKeepsCompanyRequiredEvenWithOptionalCompanyProp(): void
    {
        $component = $this->createComponent(showAccountTypeSelection: false);
        $component->onlyCompanyRegistration = true;
        $component->showOptionalCompany = true;
        $component->postMount([]);

        self::assertTrue($component->showAccountType);
        self::assertTrue($component->companyAlways);
        self::assertTrue($component->showCompany);
        self::assertTrue($component->companyRequired);
    }

    private function createComponent(bool $showAccountTypeSelection): AccountType
    {
        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => $key === 'core.loginRegistration.showAccountTypeSelection'
                ? $showAccountTypeSelection
                : false,
        );

        return new AccountType(
            $config,
            new SalesChannelContextAccessor(new RequestStack()),
            $this->createStub(TranslatorInterface::class),
            new RequestStack(),
        );
    }
}
