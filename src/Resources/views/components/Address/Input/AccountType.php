<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Resources\views\components\Address\Input;

use Webflare\ViewsTheme\Service\ComponentData;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PostMount;

#[AsTwigComponent]
class AccountType
{
    public mixed $data = null;

    public mixed $formViolations = null;

    public string $prefix = '';

    public string $idPrefix = '';

    public bool $prefixedName = true;

    public mixed $accountType = null;

    public bool $hideCustomerTypeSelect = false;

    public bool $onlyCompanyRegistration = false;

    public bool $showVat = true;

    public bool $showCompanyFields = false;

    public bool $showOptionalCompany = false;

    /**
     * @var array<string, mixed>
     */
    public array $cva = [];

    public bool $showAccountType = false;

    public bool $showCompany = false;

    public bool $companyAlways = false;

    public bool $companyRequired = true;

    public string $businessType = CustomerEntity::ACCOUNT_TYPE_BUSINESS;

    public string $accountTypeValue = CustomerEntity::ACCOUNT_TYPE_PRIVATE;

    /**
     * @var list<array{value: string, label: string, selected?: bool, disabled?: bool}>
     */
    public array $options = [];

    /**
     * @var array{id: string, name: string, value: mixed, violationPath: string}
     */
    public array $field = [];

    public function __construct(
        private readonly SystemConfigService $systemConfigService,
        private readonly SalesChannelContextAccessor $salesChannelContextAccessor,
        private readonly TranslatorInterface $translator,
        private readonly RequestStack $requestStack,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    #[PostMount]
    public function postMount(array $data): void
    {
        $salesChannelId = $this->salesChannelContextAccessor->get()?->getSalesChannelId();
        $this->formViolations = ComponentData::formViolations(
            $this->formViolations,
            $this->requestStack->getCurrentRequest(),
        );
        $showAccountTypeConfig = (bool) $this->systemConfigService->get('core.loginRegistration.showAccountTypeSelection', $salesChannelId);

        $this->showAccountType = !$this->hideCustomerTypeSelect && ($showAccountTypeConfig || $this->onlyCompanyRegistration);
        $this->companyAlways = $this->onlyCompanyRegistration;

        $resolvedType = $this->resolveAccountType();
        $this->accountTypeValue = $resolvedType;
        $isBusiness = $resolvedType === CustomerEntity::ACCOUNT_TYPE_BUSINESS;
        $optionalCompany = !$showAccountTypeConfig
            && !$this->onlyCompanyRegistration
            && $this->showOptionalCompany;
        $this->showCompany = $this->showAccountType
            || $this->companyAlways
            || $optionalCompany
            || (($showAccountTypeConfig || $this->onlyCompanyRegistration || $isBusiness) && $this->showCompanyFields);
        $this->companyRequired = !$optionalCompany;

        $this->options = $this->showAccountType ? $this->buildAccountTypeOptions($resolvedType) : [];
        $this->field = ComponentData::field(
            $this->idPrefix,
            $this->prefix,
            'accountType',
            'accountType',
            $this->accountTypeValue,
            $this->prefixedName,
            null,
            $this->formViolations,
        );
    }

    private function resolveAccountType(): string
    {
        if ($this->onlyCompanyRegistration) {
            return CustomerEntity::ACCOUNT_TYPE_BUSINESS;
        }

        $fromProp = \is_string($this->accountType) && $this->accountType !== '' ? $this->accountType : null;
        if ($fromProp !== null) {
            return $fromProp;
        }

        $fromData = ComponentData::get($this->data, 'accountType');
        if (\is_string($fromData) && $fromData !== '') {
            return $fromData;
        }

        $company = ComponentData::get($this->data, 'company');
        if (ComponentData::scalar($company) !== null) {
            return CustomerEntity::ACCOUNT_TYPE_BUSINESS;
        }

        return CustomerEntity::ACCOUNT_TYPE_PRIVATE;
    }

    /**
     * @return list<array{value: string, label: string, selected?: bool, disabled?: bool}>
     */
    private function buildAccountTypeOptions(string $selected): array
    {
        $options = [];
        if (!$this->onlyCompanyRegistration) {
            $options[] = [
                'value' => CustomerEntity::ACCOUNT_TYPE_PRIVATE,
                'label' => $this->translator->trans('account.personalTypePrivate'),
                'selected' => $selected === CustomerEntity::ACCOUNT_TYPE_PRIVATE,
            ];
        }

        $options[] = [
            'value' => CustomerEntity::ACCOUNT_TYPE_BUSINESS,
            'label' => $this->translator->trans('account.personalTypeBusiness'),
            'selected' => $selected === CustomerEntity::ACCOUNT_TYPE_BUSINESS,
        ];

        return $options;
    }
}
