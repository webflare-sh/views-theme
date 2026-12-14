<?php

declare(strict_types=1);

namespace Webflare\ViewsTheme\Tests\Unit\Resources\views\components\Account;

use PHPUnit\Framework\TestCase;
use Shopware\Core\Checkout\Customer\CustomerEntity;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Symfony\Component\EventDispatcher\EventDispatcher;
use Symfony\Component\PropertyAccess\PropertyAccessor;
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
use Webflare\ViewsTheme\Twig\ViUtilities;

final class GuestMenuTest extends TestCase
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
        $viewsDir = \dirname(__DIR__, 6) . '/src/Resources/views';
        $fsLoader = new FilesystemLoader();
        $fsLoader->addPath($viewsDir, 'ViewsTheme');

        $twig = new Environment(new ChainLoader([
            new ArrayLoader([
                'entry.html.twig' => $template,
                'stub_login.html.twig' => 'STUB:LOGIN',
                'stub_heading.html.twig' => 'STUB:HEADING',
                'stub_personal.html.twig' => 'STUB:PERSONAL',
                'stub_credentials.html.twig' => 'STUB:CREDENTIALS',
                'stub_accordion.html.twig' => 'STUB:ACCORDION',
                'stub_delete.html.twig' => 'STUB:DELETE',
            ]),
            $fsLoader,
        ]));
        $twig->getRuntime(EscaperRuntime::class)->addSafeClass(ComponentAttributes::class, ['html']);
        $twig->setLexer(new ComponentLexer($twig));
        $twig->addFilter(new TwigFilter('trans', static fn (string $v): string => 'trans:' . $v));
        $twig->addFilter(new TwigFilter('sw_sanitize', static fn (string $v): string => $v));
        $twig->addFunction(new TwigFunction('path', static fn (string $route): string => '/' . $route));
        $twig->addFunction(new TwigFunction('vi_icon', static fn (string $name): string => ''));
        $twig->addFunction(new TwigFunction('config', static fn (string $key): mixed => $key === 'core.loginRegistration.allowCustomerDeletion'));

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
        $twig->addGlobal('app', $app);
        foreach ($globals as $name => $value) {
            $twig->addGlobal($name, $value);
        }

        $stack = new ComponentStack();
        $map = [
            'ViewsTheme:Account:Menu' => [
                'key' => 'ViewsTheme:Account:Menu',
                'template' => '@ViewsTheme/components/Account/Menu.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Sidebar' => [
                'key' => 'ViewsTheme:Account:Sidebar',
                'template' => '@ViewsTheme/components/Account/Sidebar.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Actions' => [
                'key' => 'ViewsTheme:Account:Actions',
                'template' => '@ViewsTheme/components/Account/Actions.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Profile' => [
                'key' => 'ViewsTheme:Account:Profile',
                'template' => '@ViewsTheme/components/Account/Profile.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Button' => [
                'key' => 'ViewsTheme:Button',
                'template' => '@ViewsTheme/components/Button.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Login' => [
                'key' => 'ViewsTheme:Account:Login',
                'template' => 'stub_login.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Heading' => [
                'key' => 'ViewsTheme:Account:Heading',
                'template' => 'stub_heading.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Profile:Personal' => [
                'key' => 'ViewsTheme:Account:Profile:Personal',
                'template' => 'stub_personal.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Profile:Credentials' => [
                'key' => 'ViewsTheme:Account:Profile:Credentials',
                'template' => 'stub_credentials.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Accordion' => [
                'key' => 'ViewsTheme:Accordion',
                'template' => 'stub_accordion.html.twig',
                'anonymous' => true,
            ],
            'ViewsTheme:Account:Profile:Delete' => [
                'key' => 'ViewsTheme:Account:Profile:Delete',
                'template' => 'stub_delete.html.twig',
                'anonymous' => true,
            ],
        ];

        $factory = new ComponentFactory(
            new ComponentTemplateFinder($twig, ''),
            new ServiceLocator([]),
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

        return $twig->render('entry.html.twig');
    }
}
