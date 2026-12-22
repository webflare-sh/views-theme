<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Account;

use Shopware\Core\Checkout\Customer\CustomerEntity;
use Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Product\ComponentRenderTestCase;

final class GuestMenuTest extends ComponentRenderTestCase
{
    public function testAccountMenuRendersOnlyConvertAndGuestAbortForGuest(): void
    {
        $guest = $this->createCustomer(guest: true);

        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Menu />', [
            'context' => (object) ['customer' => $guest],
        ]);

        self::assertStringContainsString('href="/frontend.account.convert.page"', $html);
        self::assertStringContainsString('trans:checkout.createAccountButton', $html);
        self::assertStringContainsString('href="/frontend.account.logout.page"', $html);
        self::assertStringContainsString('trans:account.guestAbort', $html);
        self::assertStringNotContainsString('frontend.account.home.page', $html);
        self::assertStringNotContainsString('frontend.account.profile.page', $html);
        self::assertStringNotContainsString('frontend.account.address.page', $html);
        self::assertStringNotContainsString('frontend.account.order.page', $html);
        self::assertStringNotContainsString('trans:account.logout', $html);
    }

    public function testAccountMenuRendersRegisteredActionsForRegisteredCustomer(): void
    {
        $customer = $this->createCustomer(guest: false);

        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Menu />', [
            'context' => (object) ['customer' => $customer],
        ]);

        self::assertStringContainsString('frontend.account.home.page', $html);
        self::assertStringContainsString('frontend.account.profile.page', $html);
        self::assertStringContainsString('frontend.account.address.page', $html);
        self::assertStringContainsString('frontend.account.order.page', $html);
        self::assertStringContainsString('trans:account.logout', $html);
        self::assertStringNotContainsString('frontend.account.convert.page', $html);
        self::assertStringNotContainsString('trans:account.guestAbort', $html);
    }

    public function testAccountMenuRendersLoginAndRegisterForAnonymousVisitor(): void
    {
        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Menu />', [
            'context' => (object) ['customer' => null],
        ]);

        self::assertStringContainsString('STUB:LOGIN', $html);
        self::assertStringContainsString('href="/frontend.account.login.page"', $html);
        self::assertStringContainsString('trans:account.orRegisterLink', $html);
        self::assertStringNotContainsString('frontend.account.convert.page', $html);
        self::assertStringNotContainsString('trans:account.guestAbort', $html);
    }

    public function testAccountSidebarHidesRegisteredNavAndShowsGuestAbortForGuest(): void
    {
        $guest = $this->createCustomer(guest: true);

        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Sidebar />', [
            'context' => (object) ['customer' => $guest],
        ]);

        self::assertStringNotContainsString('<nav', $html);
        self::assertStringNotContainsString('frontend.account.home.page', $html);
        self::assertStringNotContainsString('frontend.account.profile.page', $html);
        self::assertStringNotContainsString('frontend.account.address.page', $html);
        self::assertStringNotContainsString('frontend.account.order.page', $html);
        self::assertStringContainsString('trans:account.greetings', $html);
        self::assertStringContainsString('Jane', $html);
        self::assertStringContainsString('href="/frontend.account.logout.page"', $html);
        self::assertStringContainsString('trans:account.guestAbort', $html);
        self::assertStringNotContainsString('trans:account.logout', $html);
    }

    public function testAccountSidebarRendersNavAndLogoutForRegisteredCustomer(): void
    {
        $customer = $this->createCustomer(guest: false);

        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Sidebar />', [
            'context' => (object) ['customer' => $customer],
        ]);

        self::assertStringContainsString('<nav', $html);
        self::assertStringContainsString('frontend.account.home.page', $html);
        self::assertStringContainsString('frontend.account.profile.page', $html);
        self::assertStringContainsString('frontend.account.address.page', $html);
        self::assertStringContainsString('frontend.account.order.page', $html);
        self::assertStringContainsString('trans:account.logout', $html);
        self::assertStringNotContainsString('trans:account.guestAbort', $html);
    }

    public function testAccountProfileHidesCredentialsChangesAndDeleteForGuest(): void
    {
        $guest = $this->createCustomer(guest: true);

        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Profile :page="page" :customer="context.customer" />', [
            'page' => new \stdClass(),
            'context' => (object) ['customer' => $guest],
        ]);

        self::assertStringContainsString('STUB:HEADING', $html);
        self::assertStringContainsString('STUB:PERSONAL', $html);
        self::assertStringNotContainsString('STUB:CREDENTIALS', $html);
        self::assertStringNotContainsString('STUB:ACCORDION', $html);
        self::assertStringNotContainsString('STUB:DELETE', $html);
    }

    public function testAccountProfileRendersCredentialsChangesAndDeleteForRegisteredCustomer(): void
    {
        $customer = $this->createCustomer(guest: false);

        $html = $this->renderTemplate('<twig:ViewsTheme:Account:Profile :page="page" :customer="context.customer" />', [
            'page' => new \stdClass(),
            'context' => (object) ['customer' => $customer],
        ]);

        self::assertStringContainsString('STUB:HEADING', $html);
        self::assertStringContainsString('STUB:PERSONAL', $html);
        self::assertStringContainsString('STUB:CREDENTIALS', $html);
        self::assertStringContainsString('STUB:ACCORDION', $html);
        self::assertStringContainsString('STUB:DELETE', $html);
    }

    private function createCustomer(bool $guest): CustomerEntity
    {
        $customer = new CustomerEntity();
        $customer->setGuest($guest);
        $customer->setTitle('Dr.');
        $customer->setFirstName('Jane');
        $customer->setLastName('Doe');

        return $customer;
    }

    /**
     * @param array<string, mixed> $globals
     */
    private function renderTemplate(string $template, array $globals = []): string
    {
        $app = (object) [
            'request' => (object) [
                'attributes' => new class () {
                    public function get(string $key): ?string
                    {
                        return $key === '_route' ? 'frontend.account.home.page' : null;
                    }
                },
            ],
        ];

        return $this->renderComponent(
            $template,
            [],
            [
                'ViewsTheme:Account:Menu' => ['Account', 'Menu'],
                'ViewsTheme:Account:Sidebar' => ['Account', 'Sidebar'],
                'ViewsTheme:Account:Actions' => ['Account', 'Actions'],
                'ViewsTheme:Account:Profile' => ['Account', 'Profile'],
                'ViewsTheme:Button' => ['Button'],
                'ViewsTheme:Account:Login' => 'stub_login.html.twig',
                'ViewsTheme:Account:Heading' => 'stub_heading.html.twig',
                'ViewsTheme:Account:Profile:Personal' => 'stub_personal.html.twig',
                'ViewsTheme:Account:Profile:Credentials' => 'stub_credentials.html.twig',
                'ViewsTheme:Accordion' => 'stub_accordion.html.twig',
                'ViewsTheme:Account:Profile:Delete' => 'stub_delete.html.twig',
            ],
            templates: [
                'stub_login.html.twig' => 'STUB:LOGIN',
                'stub_heading.html.twig' => 'STUB:HEADING',
                'stub_personal.html.twig' => 'STUB:PERSONAL',
                'stub_credentials.html.twig' => 'STUB:CREDENTIALS',
                'stub_accordion.html.twig' => 'STUB:ACCORDION',
                'stub_delete.html.twig' => 'STUB:DELETE',
            ],
            globals: $globals + ['app' => $app],
        );
    }

    protected function configValue(string $key): mixed
    {
        return $key === 'core.loginRegistration.allowCustomerDeletion';
    }

    protected function translate(string $value, array $parameters = []): string
    {
        return 'trans:' . $value;
    }
}
