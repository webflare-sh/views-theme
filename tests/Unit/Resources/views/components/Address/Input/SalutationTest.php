<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Address\Input;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Shopware\Core\System\Salutation\SalutationCollection;
use Shopware\Core\System\Salutation\SalutationEntity;
use Shopware\Core\System\SystemConfig\SystemConfigService;
use Shopware\Storefront\Page\Account\Profile\AccountProfilePage;
use Symfony\Component\HttpFoundation\RequestStack;
use Webflare\ViewsTheme\Resources\views\components\Address\Input\Salutation;
use Webflare\ViewsTheme\Service\SalesChannelContextAccessor;

final class SalutationTest extends TestCase
{
    public function testLoadsSalutationsFromAccountProfilePageAndSelectsCustomerSalutation(): void
    {
        $mr = new SalutationEntity();
        $mr->setId('sal-mr');
        $mr->setDisplayName('Mr.');

        $mrs = new SalutationEntity();
        $mrs->setId('sal-mrs');
        $mrs->setDisplayName('Mrs.');

        $page = new AccountProfilePage();
        $page->setSalutations(new SalutationCollection([$mr, $mrs]));

        $customer = new CustomerEntity();
        $customer->setSalutationId('sal-mrs');

        $config = $this->createStub(SystemConfigService::class);
        $config->method('get')->willReturnCallback(
            static fn (string $key): mixed => $key === 'core.loginRegistration.showSalutation',
        );

        $component = new Salutation(
            $config,
            new SalesChannelContextAccessor(new RequestStack()),
            new RequestStack(),
        );
        $component->page = $page;
        $component->data = $customer;
        $component->postMount([]);

        self::assertTrue($component->visible);
        self::assertSame([
            ['value' => 'sal-mr', 'label' => 'Mr.', 'selected' => false],
            ['value' => 'sal-mrs', 'label' => 'Mrs.', 'selected' => true],
        ], $component->options);
    }
}
